<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Admin\Payroll\PayrollController;
use App\Models\AcademicYear;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Mark;
use App\Models\Payroll;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Exams\Electives;
use App\Services\Exams\ExamAccess;
use App\Services\Exams\MarkEntry;
use App\Services\Fees\Money;
use App\Services\Homework\HomeworkService;
use App\Services\Mobile\PortalAccess;
use App\Services\Payroll\PayslipCalculator;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/** Staff-only things in the app: assigning homework and their own payslips. */
class PortalStaffController extends ApiController
{
    public function __construct(private PortalAccess $access) {}

    /** Sections the user may assign homework to, each with its class's subjects. */
    public function homeworkOptions(Request $request, Roster $roster): JsonResponse
    {
        $user = $this->homeworkUser($request);
        $sections = $roster->sectionsFor($user);
        $subjects = Subject::whereIn('school_class_id', $sections->pluck('school_class_id')->unique())->ordered()->get()->groupBy('school_class_id');

        return response()->json(['data' => $sections->map(fn ($s) => [
            'id' => $s->id,
            'name' => trim(($s->schoolClass?->name ?? '').' – '.$s->name),
            'subjects' => ($subjects[$s->school_class_id] ?? collect())->map(fn (Subject $sub) => ['id' => $sub->id, 'name' => $sub->name])->values(),
        ])->values()]);
    }

    public function storeHomework(Request $request, HomeworkService $homework): JsonResponse
    {
        $user = $this->homeworkUser($request);
        $data = $request->validate([
            'section_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'due_on' => ['required', 'date_format:Y-m-d'],
        ]);

        $h = $homework->assign($user, $data['section_id'], $data['subject_id'], $data['title'], $data['description'], today(), Carbon::parse($data['due_on'])->startOfDay());

        return response()->json(['data' => ['id' => $h->id, 'title' => $h->title, 'due_on_bs' => $h->due_on_bs]], 201);
    }

    private function homeworkUser(Request $request): User
    {
        $this->access->requireModule('homework');
        abort_unless(in_array($this->access->role($request), ['teacher', 'admin'], true), 403, 'Only staff can assign homework.');

        return $request->user();
    }

    /** Exam terms (unpublished ones can be edited) and the subject+section pairs this user may mark. */
    public function marksOptions(Request $request, Roster $roster, ExamAccess $examAccess): JsonResponse
    {
        $user = $this->marksUser($request);
        $year = $roster->currentYear() ?? abort(422, 'Set up an academic year first.');
        $assignments = $examAccess->assignmentsFor($user, $year);
        $pairs = $assignments === null
            ? Section::with('schoolClass')->get()->flatMap(fn (Section $s) => Subject::where('school_class_id', $s->school_class_id)->ordered()->get()->map(fn ($sub) => [$s, $sub]))
            : $assignments->load(['section.schoolClass', 'subject'])->map(fn ($a) => [$a->section, $a->subject])->filter(fn ($p) => $p[0] && $p[1]);

        return response()->json(['data' => [
            'terms' => ExamTerm::where('academic_year_id', $year->id)->ordered()->get()->map(fn (ExamTerm $t) => ['id' => $t->id, 'name' => $t->name, 'published' => $t->isPublished()])->values(),
            'subjects' => $pairs->map(fn ($p) => [
                'section_id' => $p[0]->id,
                'subject_id' => $p[1]->id,
                'name' => trim($p[0]->schoolClass?->name.' – '.$p[0]->name).' · '.$p[1]->name,
                'theory_full' => (float) $p[1]->theory_full_marks,
                'practical_full' => $p[1]->hasPractical() ? (float) $p[1]->practical_full_marks : null,
                'elective' => $p[1]->isElective(),
            ])->values(),
        ]]);
    }

    /** One subject's mark sheet for a section and term. */
    public function marks(Request $request, Roster $roster, ExamAccess $examAccess, Electives $electives): JsonResponse
    {
        $user = $this->marksUser($request);
        $year = $roster->currentYear() ?? abort(422, 'Set up an academic year first.');
        [$term, $section, $subject] = $this->marksTarget($request, $year);
        abort_unless($examAccess->canEnter($user, $year, $subject, $section->id), 403, 'You are not assigned to this subject and section.');
        $marks = Mark::where('exam_term_id', $term->id)->where('subject_id', $subject->id)->get()->keyBy('enrollment_id');

        return response()->json(['data' => [
            'locked' => $term->isPublished(),
            'theory_full' => (float) $subject->theory_full_marks,
            'practical_full' => $subject->hasPractical() ? (float) $subject->practical_full_marks : null,
            'elective' => $subject->isElective(),
            // An elective lists only the students who take it.
            'students' => $electives->takers($subject, $roster->enrollmentsIn($section, $year))->map(fn ($e) => [
                'enrollment_id' => $e->id,
                'roll_no' => $e->roll_no,
                'name' => $e->student?->fullName(),
                'theory' => $marks->get($e->id)?->theory,
                'practical' => $marks->get($e->id)?->practical,
                'absent' => (bool) $marks->get($e->id)?->absent,
            ])->values(),
        ]]);
    }

    public function saveMarks(Request $request, Roster $roster, MarkEntry $entry): JsonResponse
    {
        $user = $this->marksUser($request);
        $year = $roster->currentYear() ?? abort(422, 'Set up an academic year first.');
        [$term, $section, $subject] = $this->marksTarget($request, $year);
        $saved = $entry->save($user, $year, $term, $section, $subject, (array) $request->input('marks', []));

        return response()->json(['data' => ['saved' => $saved]]);
    }

    private function marksUser(Request $request): User
    {
        $this->access->requireModule('exams');
        abort_unless(in_array($this->access->role($request), ['teacher', 'admin'], true), 403, 'Only staff can enter marks.');

        return $request->user();
    }

    /** @return array{0: ExamTerm, 1: Section, 2: Subject} */
    private function marksTarget(Request $request, AcademicYear $year): array
    {
        $term = ExamTerm::where('academic_year_id', $year->id)->findOrFail($request->integer('term'));
        $section = Section::findOrFail($request->integer('section'));
        $subject = Subject::where('school_class_id', $section->school_class_id)->findOrFail($request->integer('subject'));

        return [$term, $section, $subject];
    }

    /** Accountant/admin money overview: collections, dues, approvals waiting, recent receipts, dues by class. */
    public function accounts(Request $request, AttendanceService $calendar): JsonResponse
    {
        $this->access->requireModule('fees');
        abort_unless(in_array($this->access->role($request), ['accountant', 'admin'], true), 403, 'Only accountants and admins can see this.');
        [$y, $m] = $calendar->currentBsMonth();
        [$from, $to] = $calendar->bsMonthRange($y, $m) ?? [today()->startOfMonth(), today()];
        $rs = fn (int $p) => Money::format($p);
        $outstanding = FeeInvoice::outstanding();

        $byClass = FeeInvoice::outstanding()
            ->join('enrollments', 'enrollments.id', '=', 'fee_invoices.enrollment_id')
            ->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
            ->selectRaw('school_classes.id as class_id, school_classes.name as class, SUM(fee_invoices.amount + fee_invoices.fine - fee_invoices.paid) as due, COUNT(DISTINCT fee_invoices.student_id) as students')
            ->groupBy('school_classes.id', 'school_classes.name')->orderByDesc('due')->get();

        return response()->json(['data' => [
            'month' => AttendanceService::BS_MONTHS[$m].' '.$y,
            'today' => $rs((int) FeePayment::counted()->whereDate('paid_on', today())->sum('amount')),
            'this_month' => $rs((int) FeePayment::counted()->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])->sum('amount')),
            'outstanding' => $rs((int) (clone $outstanding)->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as d')->value('d')),
            'students_with_dues' => (clone $outstanding)->distinct()->count('student_id'),
            'pending_approval' => FeePayment::valid()->where('approval', 'pending')->count(),
            // Last 14 days' collection, oldest first, for the column chart.
            'daily' => $this->dailyCollection($rs),
            'by_class' => $byClass->map(fn ($r) => ['class_id' => (int) $r->class_id, 'class' => $r->class, 'due' => $rs((int) $r->due), 'students' => (int) $r->students])->values(),
            'recent' => FeePayment::with('student')->valid()->latest('id')->limit(15)->get()->map(fn (FeePayment $p) => [
                'receipt_no' => $p->receipt_no,
                'student' => $p->student?->fullName(),
                'amount' => $rs($p->amount),
                'method' => $p->method?->label(),
                'paid_bs' => $p->paid_on ? NepaliDate::bs($p->paid_on, 'Y-m-d') : null,
                'pending' => $p->isPending(),
            ])->values(),
        ]]);
    }

    /** Collection per day for the last 14 days (oldest first), one query. */
    private function dailyCollection(callable $rs): array
    {
        $from = today()->subDays(13);
        $sums = FeePayment::counted()->whereDate('paid_on', '>=', $from)
            ->get(['paid_on', 'amount'])
            ->groupBy(fn (FeePayment $p) => $p->paid_on->toDateString())
            ->map(fn ($g) => (int) $g->sum('amount'));

        return collect(range(0, 13))->map(function (int $i) use ($from, $sums, $rs) {
            $day = $from->copy()->addDays($i);
            $sum = $sums[$day->toDateString()] ?? 0;

            return ['date' => $day->toDateString(), 'date_bs' => NepaliDate::bs($day, 'Y-m-d'), 'amount' => $sum, 'amount_formatted' => $rs($sum)];
        })->all();
    }

    public function payslips(Request $request): JsonResponse
    {
        $this->access->requireModule('payroll');
        abort_if(PortalAccess::isFamily($this->access->role($request)), 403, 'Only staff have payslips.');
        $staff = StaffMember::where('user_id', $request->user()->id)->first();
        if (! $staff) {
            return response()->json(['data' => ['payslips' => [], 'linked' => false]]);
        }
        $rs = fn ($v) => Money::format(PayslipCalculator::paisa($v));

        // Every figure comes from the payslip itself (as on its PDF), never from the current salary structure.
        $rows = Payroll::where('staff_id', $staff->id)->orderByDesc('year_bs')->orderByDesc('month_bs')->limit(24)->get();
        $payslips = $rows->map(fn (Payroll $p) => [
            'id' => $p->id,
            'month' => (PayrollController::MONTHS_BS[$p->month_bs] ?? $p->month_bs).' '.$p->year_bs,
            'basic' => $rs($p->basic_salary),
            'allowances' => $rs($p->total_allowance),
            'deductions' => $rs($p->total_deduction),
            'net' => $rs($p->net_salary),
            'gross' => $rs($p->grossSalary()),
            'breakdown' => $this->payslipBreakdown($p),
            'lines' => $this->payslipLines($p),
            'school_ssf' => $p->ssf_enrolled ? $rs($p->ssf_employer) : null,
            'tds_adjusted' => $p->tdsOverridden(),
            'status' => $p->payment_status,
            'paid_bs' => $p->paid_at ? NepaliDate::bs($p->paid_at, 'Y-m-d') : null,
            'payment_mode' => $p->payment_mode,
            'pdf_url' => URL::temporarySignedRoute('documents.payslip', now()->addMinutes(30), ['payroll' => $p->id]),
        ])->values();

        return response()->json(['data' => [
            'linked' => true,
            'name' => $staff->name,
            'designation' => $staff->designation,
            // Older app versions show this under every payslip: the latest payslip's lines. Newer ones use each payslip's own "breakdown".
            'breakdown' => $rows->isNotEmpty() ? $this->payslipBreakdown($rows->first()) : [],
            'payslips' => $payslips,
        ]]);
    }

    /**
     * A payslip's stored lines in the order of its PDF (resources/views/pdf/payslip.blade.php): the basic salary
     * and allowances, then PF, CIT, SSF employee share, income tax (TDS) and other deductions. Lines of zero
     * are left out, except the basic salary.
     *
     * @return list<array{key: string, label: string, type: 'earning'|'deduction', amount: int, amount_formatted: string}>
     */
    private function payslipLines(Payroll $payroll): array
    {
        $lines = [
            'basic_salary' => [__('Basic salary'), 'earning'],
            'dearness_allowance' => [__('Dearness allowance'), 'earning'],
            'hra_allowance' => [__('House rent allowance'), 'earning'],
            'other_allowance' => [__('Other allowances'), 'earning'],
            'pf_deduction' => [__('Provident fund'), 'deduction'],
            'cit_deduction' => [__('Citizen Investment Trust'), 'deduction'],
            'ssf_employee' => [__('SSF (employee share)'), 'deduction'],
            'tds' => [__('Income tax (TDS)'), 'deduction'],
            'other_deduction' => [__('Other deductions'), 'deduction'],
        ];

        $shown = [];
        foreach ($lines as $key => [$label, $type]) {
            $amount = PayslipCalculator::paisa($payroll->{$key});
            if ($amount > 0 || $key === 'basic_salary') {
                $shown[] = ['key' => $key, 'label' => $label, 'type' => $type, 'amount' => $amount, 'amount_formatted' => Money::format($amount)];
            }
        }

        return $shown;
    }

    /**
     * The allowance and deduction lines of a payslip as label => amount ("- रु …" for deductions), the shape of
     * the response's "breakdown".
     *
     * @return array<string, string>
     */
    private function payslipBreakdown(Payroll $payroll): array
    {
        return collect($this->payslipLines($payroll))
            ->reject(fn (array $line) => $line['key'] === 'basic_salary')
            ->mapWithKeys(fn (array $line) => [$line['label'] => ($line['type'] === 'deduction' ? '- ' : '').$line['amount_formatted']])
            ->all();
    }
}
