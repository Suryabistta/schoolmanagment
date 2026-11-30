<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceStatus;
use App\Models\BedAllocation;
use App\Models\BookIssue;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentOutpass;
use App\Models\StudentTransport;
use App\Services\Attendance\AttendanceService;
use App\Services\Exams\ExamRoutine;
use App\Services\Exams\ResultService;
use App\Services\Fees\Gateways\GatewayManager;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\IdCards\StudentIdLink;
use App\Services\Mobile\PortalAccess;
use App\Support\NepaliDate;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * A parent's view of one child (?student=ID, default the first child): attendance, fees, results.
 * Only the parent's own children are reachable (PortalAccess::child), and each part needs its module.
 * Money is in paisa (integers) with a formatted copy for display.
 */
class PortalChildController extends ApiController
{
    public function __construct(private PortalAccess $access) {}

    /** One BS month (?month=2083-08) of the child's attendance, with a summary. */
    public function attendance(Request $request, AttendanceService $attendance): JsonResponse
    {
        $this->access->requireModule('attendance');
        $student = $this->student($request);
        $enrollment = $student->currentEnrollment;

        [$bsYear, $bsMonth] = PortalController::bsMonth($request, $attendance);
        $range = $attendance->bsMonthRange($bsYear, $bsMonth);
        abort_if($range === null, 422, 'That month is outside the supported calendar.');
        [$from, $to] = $range;
        $until = $to->min(today());

        $records = $enrollment
            ? StudentAttendance::where('enrollment_id', $enrollment->id)
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->get()->keyBy(fn (StudentAttendance $a) => $a->date->toDateString())
            : collect();
        $holidays = $attendance->holidaysBetween($from, $to);

        $days = [];
        if ($from->lte($until)) {
            foreach (CarbonPeriod::create($from, $until) as $day) {
                $key = $day->toDateString();
                $record = $records->get($key);
                $days[] = [
                    'date' => $key,
                    'date_bs' => NepaliDate::bs($day, 'Y-m-d'),
                    'day_name' => $day->format('l'),
                    'status' => $record?->status->value,
                    'remark' => $record?->remark,
                    'holiday' => $record ? null : ($holidays[$key] ?? null),
                ];
            }
        }

        $counts = collect(AttendanceStatus::cases())->mapWithKeys(fn (AttendanceStatus $s) => [$s->value => $records->filter(fn ($r) => $r->status === $s)->count()]);
        $marked = $records->count();
        $attended = $records->filter(fn ($r) => $r->status->attended())->count();

        return response()->json(['data' => [
            'student' => $this->access->childJson($student),
            'trend' => $enrollment ? $this->attendanceTrend($enrollment->id, $bsYear, $bsMonth, $attendance) : [],
            'month' => ['year' => $bsYear, 'month' => $bsMonth, 'name' => AttendanceService::BS_MONTHS[$bsMonth]],
            'summary' => [
                ...$counts->all(),
                'days_marked' => $marked,
                'percent' => $marked > 0 ? round($attended / $marked * 100, 1) : null,
            ],
            'days' => array_reverse($days), // newest first
        ]]);
    }

    /**
     * Attendance % for the 6 BS months up to the given one (oldest first), for the trend chart.
     * Months with nothing marked have a null percent (shown as a gap, not as 0%).
     *
     * @return list<array<string, mixed>>
     */
    private function attendanceTrend(int $enrollmentId, int $year, int $month, AttendanceService $attendance): array
    {
        $months = [];
        [$y, $m] = [$year, $month];
        for ($i = 0; $i < 6; $i++) {
            if ($range = $attendance->bsMonthRange($y, $m)) {
                $months[] = ['year' => $y, 'month' => $m, 'range' => $range];
            }
            [$y, $m] = $m === 1 ? [$y - 1, 12] : [$y, $m - 1];
        }
        $months = array_reverse($months);
        if ($months === []) {
            return [];
        }
        $records = StudentAttendance::where('enrollment_id', $enrollmentId)
            ->whereBetween('date', [$months[0]['range'][0]->toDateString(), end($months)['range'][1]->toDateString()])
            ->get(['date', 'status']);

        return array_map(function (array $mo) use ($records) {
            [$from, $to] = $mo['range'];
            $in = $records->filter(fn ($r) => $r->date->betweenIncluded($from, $to));
            $marked = $in->count();

            return [
                'year' => $mo['year'],
                'month' => $mo['month'],
                'name' => AttendanceService::BS_MONTHS[$mo['month']],
                'marked' => $marked,
                'percent' => $marked > 0 ? round($in->filter(fn ($r) => $r->status->attended())->count() / $marked * 100, 1) : null,
            ];
        }, $months);
    }

    /** Outstanding fees (oldest first, with late fines), recent payments, and a link to pay online. */
    public function fees(Request $request, PaymentService $payments, GatewayManager $gateways): JsonResponse
    {
        $this->access->requireModule('fees');
        $student = $this->student($request);

        $dues = $payments->dues($student);
        $total = (int) $dues->sum('due');
        $recent = FeePayment::where('student_id', $student->id)->valid()->latest('paid_on')->latest('id')->limit(10)->get();
        $canPayOnline = $total > 0 && $gateways->available() !== [];

        return response()->json(['data' => [
            'student' => $this->access->childJson($student),
            'total_due' => $total,
            'total_due_formatted' => Money::format($total),
            // Paid ahead and held for later invoices (FeeCreditEntry ledger).
            'advance' => $advance = $payments->advance($student),
            'advance_formatted' => Money::format($advance),
            // This academic year's bills vs what's paid, for the progress meter.
            'year_billed' => $billed = (int) FeeInvoice::where('student_id', $student->id)
                ->where('academic_year_id', $student->currentEnrollment?->academic_year_id)->sum(DB::raw('amount + fine')),
            'year_paid' => $paid = (int) FeeInvoice::where('student_id', $student->id)
                ->where('academic_year_id', $student->currentEnrollment?->academic_year_id)->sum('paid'),
            'year_billed_formatted' => Money::format($billed),
            'year_paid_formatted' => Money::format($paid),
            'dues' => $dues->map(fn (FeeInvoice $i) => [
                'invoice_no' => $i->invoice_no,
                'period' => $i->periodLabel(),
                'due_on' => $i->due_on?->toDateString(),
                'due_on_bs' => $i->due_on ? NepaliDate::bs($i->due_on, 'Y-m-d') : null,
                'amount' => $i->amount,
                'fine' => $i->fine + $i->pending_fine,
                'paid' => $i->paid,
                'due' => $i->due,
                'due_formatted' => Money::format($i->due),
                'is_overdue' => $i->due_on !== null && $i->due_on->lt(today()),
            ])->values(),
            'payments' => $recent->map(fn (FeePayment $p) => [
                'receipt_no' => $p->receipt_no,
                'paid_on' => $p->paid_on?->toDateString(),
                'paid_on_bs' => $p->paid_on ? NepaliDate::bs($p->paid_on, 'Y-m-d') : null,
                'amount' => $p->amount,
                'amount_formatted' => Money::format($p->amount),
                'method' => $p->method?->value,
                'is_pending' => $p->isPending(),
                'is_test' => $p->isTest(),
                'excess' => (int) $p->unallocated,
                'pdf_url' => URL::temporarySignedRoute('documents.receipt', now()->addMinutes(30), ['payment' => $p->id]),
            ])->values(),
            // Opens the school's own eSewa/Khalti payment page for this child, already identified.
            'pay_url' => $canPayOnline
                ? URL::temporarySignedRoute('fees.pay.app', now()->addMinutes(30), ['student' => $student->id])
                : null,
        ]]);
    }

    /** Published exam results of the current year, one entry per term, with grades for the subjects the child takes. */
    public function results(Request $request, ResultService $results): JsonResponse
    {
        $this->access->requireModule('exams');
        $student = $this->student($request);
        $enrollment = $student->currentEnrollment;
        if (! $enrollment) {
            return response()->json(['data' => ['student' => $this->access->childJson($student), 'terms' => []]]);
        }

        $subjects = $results->subjectsFor(Section::findOrFail($enrollment->section_id))->keyBy('id');
        $terms = ExamTerm::where('academic_year_id', $enrollment->academic_year_id)->published()->ordered()->get();

        $data = $terms->map(function (ExamTerm $term) use ($results, $enrollment, $subjects) {
            $r = $results->forEnrollment($enrollment, $term);
            if (! $r) {
                return null;
            }

            return [
                'term' => $term->name,
                'term_np' => $term->name_np,
                'pdf_url' => URL::temporarySignedRoute('documents.report-card', now()->addMinutes(30), ['enrollment' => $enrollment->id, 'term' => $term->id]),
                'result_on' => $term->result_on?->toDateString(),
                'gpa' => $r->gpa,
                // Withheld: an elective choice is still missing, so there is no overall grade yet (not NG).
                'grade' => $r->isWithheld() ? '–' : $r->grade->letter,
                'remark' => $r->isWithheld() ? 'Result withheld: elective subject not chosen yet' : $r->grade->remark,
                'withheld' => $r->isWithheld(),
                'missing_electives' => array_keys($r->missingElectives),
                'percent' => $r->percent(),
                'obtained' => $r->obtained,
                'full' => $r->full,
                'rank' => $r->rank,
                'passed' => $r->passed(),
                'complete' => $r->complete,
                'subjects' => collect($r->subjects)->map(fn (array $row, int $subjectId) => [
                    'name' => $subjects->get($subjectId)?->name,
                    'name_np' => $subjects->get($subjectId)?->name_np,
                    'theory' => $row['theory'],
                    'practical' => $row['practical'],
                    'percent' => ($full = (float) ($subjects->get($subjectId)?->theory_full_marks ?? 0) + (float) ($subjects->get($subjectId)?->practical_full_marks ?? 0)) > 0
                        ? round(((float) $row['theory'] + (float) $row['practical']) / $full * 100, 1) : null,
                    'absent' => $row['absent'],
                    'grade' => $row['grade']->finalGrade->letter,
                    'point' => $row['grade']->point(),
                    'passed' => $row['grade']->passed(),
                ])->values(),
            ];
        })->filter()->values();

        return response()->json(['data' => ['student' => $this->access->childJson($student), 'terms' => $data]]);
    }

    /** The child's bus: route, vehicle, driver contact, and their stop with pickup/drop times. */
    public function transport(Request $request): JsonResponse
    {
        $this->access->requireModule('transport');
        $student = $this->student($request);
        $assignment = StudentTransport::with(['route.vehicle', 'pickupPoint'])
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->latest('id')->first();

        $route = $assignment?->route;
        $vehicle = $route?->vehicle;
        $stop = $assignment?->pickupPoint;

        return response()->json(['data' => [
            'student' => $this->access->childJson($student),
            'assigned' => $assignment !== null,
            'route' => $route ? ['name' => $route->name, 'from' => $route->start_point, 'to' => $route->end_point, 'description' => $route->description] : null,
            'vehicle' => $vehicle ? [
                'bus_no' => $vehicle->bus_no,
                'driver_name' => $vehicle->driver_name,
                'driver_phone' => $vehicle->driver_phone,
                'helper_name' => $vehicle->helper_name,
                'helper_phone' => $vehicle->helper_phone,
            ] : null,
            'stop' => $stop ? [
                'name' => $stop->stop_name,
                'pickup_time' => $stop->pickup_time ? substr((string) $stop->pickup_time, 0, 5) : null,
                'drop_time' => $stop->drop_time ? substr((string) $stop->drop_time, 0, 5) : null,
                'monthly_fare_formatted' => $stop->monthly_fare !== null ? Money::format((int) round((float) $stop->monthly_fare * 100)) : null,
            ] : null,
        ]]);
    }

    /** Books the child has out (with due dates and any late fine so far) and recent returns. */
    public function library(Request $request): JsonResponse
    {
        $this->access->requireModule('library');
        $student = $this->student($request);
        $perDay = (float) setting('library_fine_per_day', 5.0);
        $issues = BookIssue::with('book')->where('student_id', $student->id)->latest('issued_at')->limit(30)->get();

        $json = function (BookIssue $i) use ($perDay) {
            $overdueDays = ! $i->returned_at && $i->due_at && $i->due_at->lt(today()) ? (int) $i->due_at->diffInDays(today()) : 0;
            $fine = $i->returned_at ? (float) $i->fine_amount : $overdueDays * $perDay;

            return [
                'title' => $i->book?->title,
                'author' => $i->book?->author,
                'issued_bs' => $i->issued_at ? NepaliDate::bs($i->issued_at, 'Y-m-d') : null,
                'due_bs' => $i->due_at ? NepaliDate::bs($i->due_at, 'Y-m-d') : null,
                'returned_bs' => $i->returned_at ? NepaliDate::bs($i->returned_at, 'Y-m-d') : null,
                'overdue_days' => $overdueDays,
                'fine_formatted' => $fine > 0 ? Money::format((int) round($fine * 100)) : null,
                'fine_paid' => (bool) $i->fine_paid,
            ];
        };

        return response()->json(['data' => [
            'student' => $this->access->childJson($student),
            'borrowed' => $issues->whereNull('returned_at')->map($json)->values(),
            'returned' => $issues->whereNotNull('returned_at')->take(10)->map($json)->values(),
        ]]);
    }

    /** The child's hostel bed (building, room, bed, warden contact, monthly fee). */
    public function hostel(Request $request): JsonResponse
    {
        $this->access->requireModule('hostel');
        $student = $this->student($request);
        $bed = BedAllocation::with('room.building')->where('student_id', $student->id)->where('status', 'active')->latest('id')->first();
        $building = $bed?->room?->building;

        return response()->json(['data' => [
            'student' => $this->access->childJson($student),
            'allocated' => $bed !== null,
            'building' => $building?->name,
            'type' => $building?->type,
            'room' => $bed?->room?->room_no,
            'bed' => $bed?->bed_no,
            'warden_name' => $building?->warden_name,
            'warden_phone' => $building?->warden_phone,
            'monthly_fee' => $bed?->room ? Money::format((int) round((float) $bed->room->monthly_fee * 100)) : null,
        ]]);
    }

    /** The child's gate passes, newest first. */
    public function outpasses(Request $request): JsonResponse
    {
        $this->access->requireModule('outpass');
        $student = $this->student($request);

        return response()->json(['data' => [
            'student' => $this->access->childJson($student),
            'passes' => StudentOutpass::where('student_id', $student->id)->latest('departure_at')->limit(20)->get()->map(fn (StudentOutpass $o) => [
                'type' => str_replace('_', ' ', (string) $o->pass_type),
                'reason' => $o->reason,
                'status' => $o->status,
                'departure' => $o->departure_at ? NepaliDate::bs($o->departure_at, 'Y-m-d').' '.$o->departure_at->format('H:i') : null,
                'expected_return' => $o->expected_return_at ? NepaliDate::bs($o->expected_return_at, 'Y-m-d').' '.$o->expected_return_at->format('H:i') : null,
                'returned' => $o->actual_return_at ? NepaliDate::bs($o->actual_return_at, 'Y-m-d').' '.$o->actual_return_at->format('H:i') : null,
                'picked_up_by' => $o->guardian_name,
            ])->values(),
        ]]);
    }

    /** Published exam routines for the child's class, with a signed admit card per exam. */
    public function exams(Request $request, ExamRoutine $routine): JsonResponse
    {
        $this->access->requireModule('exams');
        $enrollment = $this->student($request)->currentEnrollment;

        return response()->json(['data' => $enrollment ? $routine->forEnrollment($enrollment) : []]);
    }

    /** Digital ID card: the app draws the QR itself, so it still shows offline once loaded. */
    public function idCard(Request $request, StudentIdLink $link): JsonResponse
    {
        // Full record: a signed-in student's own model is loaded with only the login columns.
        $student = $this->student($request)->fresh(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear']);
        $enrollment = $student->currentEnrollment ?? abort(404, 'This student is not enrolled this year.');

        return response()->json(['data' => [
            'name' => $student->fullName(),
            'name_np' => $student->name_np,
            'photo_url' => $student->signedPhotoUrl(),
            'admission_no' => $student->admission_no,
            'class' => $enrollment->section?->schoolClass?->name,
            'section' => $enrollment->section?->name,
            'roll_no' => $enrollment->roll_no,
            'blood_group' => $student->blood_group,
            'year' => $enrollment->academicYear?->name,
            'school' => setting('school_name') ?: current_school()?->name,
            'school_phone' => setting('phone'),
            'guardian_phone' => $student->primaryGuardian()?->phone,
            'qr_url' => $link->url($enrollment),
        ]]);
    }

    private function student(Request $request): Student
    {
        abort_unless(PortalAccess::isFamily($this->access->role($request)), 403, 'Only parents and students can see this.');

        return $this->access->child($request) ?? abort(404, 'No child is linked to your account yet.');
    }
}
