<?php

namespace App\Services\Analytics;

use App\Enums\AttendanceStatus;
use App\Enums\InquiryStatus;
use App\Models\AcademicYear;
use App\Models\AdmissionInquiry;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Attendance\AttendanceService;
use App\Services\Exams\ResultService;
use App\Services\Exams\StudentResult;
use App\Services\Fees\Money;
use App\Services\ModuleManager;
use App\Support\NepaliDate;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;

/**
 * Numbers behind the school's Analytics page and dashboard. Every section is computed only when its
 * module is on, and results are cached for 10 minutes per school (the queries scan whole tables).
 * Money is in paisa; labels are BS dates.
 */
class SchoolAnalytics
{
    /** Period in days for trends, and an optional class to narrow attendance/grades/at-risk. */
    private int $days = 30;

    private ?int $classId = null;

    public function __construct(private ModuleManager $modules, private AttendanceService $attendance, private ResultService $results) {}

    public function filter(int $days, ?int $classId): static
    {
        $this->days = in_array($days, [30, 90, 180], true) ? $days : 30;
        $this->classId = $classId ?: null;

        return $this;
    }

    /** @return list<int>|null section ids of the chosen class (null = whole school) */
    private function sectionFilter(): ?array
    {
        return $this->classId ? Section::where('school_class_id', $this->classId)->pluck('id')->all() : null;
    }

    private function on(string $module): bool
    {
        return $this->modules->enabled($module);
    }

    private function cached(string $key, callable $fn): mixed
    {
        return Cache::remember(school_cache_key('analytics:'.$key.':'.$this->days.':'.($this->classId ?? 'all').':'.today()->toDateString()), 600, $fn);
    }

    /** Headline tiles: label, value, hint, status (good|warning|serious|null), url. */
    public function kpis(): array
    {
        return $this->cached('kpis', function () {
            $tiles = [];
            if ($this->on('students')) {
                $tiles[] = ['label' => 'Active students', 'value' => number_format(Student::active()->count()), 'hint' => null, 'status' => null, 'url' => route('admin.students.index')];
            }
            if ($this->on('staff')) {
                $tiles[] = ['label' => 'Active staff', 'value' => number_format(StaffMember::where('status', 'active')->count()), 'hint' => null, 'status' => null, 'url' => null];
            }
            if ($this->on('attendance')) {
                $marked = StudentAttendance::whereDate('date', today())->count();
                $attended = StudentAttendance::whereDate('date', today())->whereIn('status', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])->count();
                $pct = $marked ? round($attended / $marked * 100, 1) : null;
                $tiles[] = [
                    'label' => "Today's attendance",
                    'value' => $pct === null ? '–' : $pct.'%',
                    'hint' => $marked ? "{$attended} of {$marked} marked present" : ($this->attendance->holidayOn(today()) ?? 'Not taken yet'),
                    'status' => $pct === null ? null : ($pct >= 90 ? 'good' : ($pct >= 75 ? 'warning' : 'serious')),
                    'url' => route('admin.attendance.index'),
                ];
                $pending = LeaveRequest::pending()->count();
                $tiles[] = ['label' => 'Leave to review', 'value' => (string) $pending, 'hint' => null, 'status' => $pending ? 'warning' : null, 'url' => route('admin.attendance.leave.index')];
            }
            if ($this->on('fees')) {
                [$y, $m] = $this->attendance->currentBsMonth();
                $range = $this->attendance->bsMonthRange($y, $m);
                $collected = $range ? (int) FeePayment::counted()->whereBetween('paid_on', [$range[0]->toDateString(), $range[1]->toDateString()])->sum('amount') : 0;
                $outstanding = (int) FeeInvoice::outstanding()->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as due')->value('due');
                $tiles[] = ['label' => 'Fees collected this month', 'value' => Money::format($collected), 'hint' => AttendanceService::BS_MONTHS[$m].' '.$y, 'status' => null, 'url' => null];
                $tiles[] = ['label' => 'Outstanding dues', 'value' => Money::format($outstanding), 'hint' => null, 'status' => $outstanding > 0 ? 'warning' : 'good', 'url' => null];
            }
            if ($this->on('admissions')) {
                $new = AdmissionInquiry::where('status', InquiryStatus::New)->count();
                $tiles[] = ['label' => 'New admission inquiries', 'value' => (string) $new, 'hint' => null, 'status' => null, 'url' => route('admin.admission-inquiries.index')];
            }

            return $tiles;
        });
    }

    /** Attendance % per school day for the chosen period (days without records are left out). */
    public function attendanceTrend(): ?array
    {
        if (! $this->on('attendance')) {
            return null;
        }

        return $this->cached('attendance-trend', function () {
            $sections = $this->sectionFilter();
            $rows = StudentAttendance::where('date', '>=', today()->subDays($this->days - 1)->toDateString())
                ->when($sections !== null, fn ($q) => $q->whereIn('section_id', $sections))
                ->selectRaw('date, COUNT(*) as marked, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as attended', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
                ->groupBy('date')->orderBy('date')->get();

            return [
                'labels' => $rows->map(fn ($r) => NepaliDate::bs($r->date, 'm-d'))->all(),
                'values' => $rows->map(fn ($r) => round($r->attended / max(1, $r->marked) * 100, 1))->all(),
                'dates' => $rows->map(fn ($r) => NepaliDate::bs($r->date, 'Y-m-d'))->all(),
            ];
        });
    }

    /** Absences this BS month per section. */
    public function absencesBySection(): ?array
    {
        if (! $this->on('attendance')) {
            return null;
        }

        return $this->cached('absences', function () {
            [$y, $m] = $this->attendance->currentBsMonth();
            [$from, $to] = $this->attendance->bsMonthRange($y, $m) ?? [today()->startOfMonth(), today()];
            $sections = $this->sectionFilter();
            $counts = StudentAttendance::where('status', AttendanceStatus::Absent->value)
                ->when($sections !== null, fn ($q) => $q->whereIn('section_id', $sections))
                ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
                ->selectRaw('section_id, COUNT(*) as total')->groupBy('section_id')->pluck('total', 'section_id');
            $sections = Section::with('schoolClass')->whereIn('id', $counts->keys())->get()
                ->sortBy(fn ($s) => [$s->schoolClass?->sort_order, $s->name]);

            return [
                'month' => AttendanceService::BS_MONTHS[$m].' '.$y,
                'labels' => $sections->map(fn ($s) => trim(($s->schoolClass?->name ?? '').' '.$s->name))->values()->all(),
                'values' => $sections->map(fn ($s) => (int) $counts[$s->id])->values()->all(),
            ];
        });
    }

    /** Fees collected per BS month for the last 12 months (rupees, for the chart). */
    public function feeCollection(): ?array
    {
        if (! $this->on('fees')) {
            return null;
        }

        return $this->cached('fees', function () {
            $months = [];
            [$y, $m] = $this->attendance->currentBsMonth();
            for ($i = 0; $i < 12; $i++) {
                $months[] = [$y, $m];
                [$y, $m] = $m === 1 ? [$y - 1, 12] : [$y, $m - 1];
            }
            $months = array_reverse($months);
            $first = $this->attendance->bsMonthRange(...$months[0]);
            $payments = $first ? FeePayment::counted()->where('paid_on', '>=', $first[0]->toDateString())->get(['paid_on', 'amount']) : collect();
            $byMonth = $payments->groupBy(fn ($p) => NepaliDate::bs($p->paid_on, 'Y-m'))->map->sum('amount');

            return [
                'labels' => array_map(fn ($ym) => mb_substr(AttendanceService::BS_MONTHS[$ym[1]], 0, 3).' '.mb_substr((string) $ym[0], 2), $months),
                'values' => array_map(fn ($ym) => round(($byMonth[sprintf('%04d-%02d', $ym[0], $ym[1])] ?? 0) / 100, 2), $months),
                'full' => array_map(fn ($ym) => AttendanceService::BS_MONTHS[$ym[1]].' '.$ym[0], $months),
            ];
        });
    }

    /** Students per class in the current year, split by gender. */
    public function enrollment(): ?array
    {
        if (! $this->on('students') || ! ($year = AcademicYear::current()->first())) {
            return null;
        }

        return $this->cached('enrollment', function () use ($year) {
            $rows = Enrollment::where('enrollments.academic_year_id', $year->id)
                ->join('students', 'students.id', '=', 'enrollments.student_id')
                ->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
                ->where('students.status', 'active')->whereNull('students.deleted_at')
                ->selectRaw('school_classes.name as class, school_classes.sort_order as sort, students.gender as gender, COUNT(*) as total')
                ->groupBy('school_classes.name', 'school_classes.sort_order', 'students.gender')
                ->orderBy('school_classes.sort_order')->get();
            $classes = $rows->pluck('class')->unique()->values();
            $series = fn (string $g) => $classes->map(fn ($c) => (int) ($rows->first(fn ($r) => $r->class === $c && $r->gender === $g)?->total ?? 0))->all();

            return ['labels' => $classes->all(), 'female' => $series('female'), 'male' => $series('male'), 'other' => $series('other'), 'year' => $year->name];
        });
    }

    /** Grade distribution of the most recently published term (whole school). */
    public function grades(): ?array
    {
        if (! $this->on('exams') || ! ($year = AcademicYear::current()->first())) {
            return null;
        }
        $term = ExamTerm::where('academic_year_id', $year->id)->published()->orderByDesc('published_at')->first();
        if (! $term) {
            return null;
        }

        return $this->cached('grades:'.$term->id, function () use ($term) {
            $order = ['A+', 'A', 'B+', 'B', 'C+', 'C', 'D', 'NG'];
            $counts = array_fill_keys($order, 0);
            $sectionIds = Enrollment::where('academic_year_id', $term->academic_year_id)->distinct()->pluck('section_id')
                ->when($this->sectionFilter() !== null, fn ($c) => $c->intersect($this->sectionFilter()));
            foreach (Section::whereIn('id', $sectionIds)->get() as $section) {
                foreach ($this->results->forTerm($term, $section)['results'] as $r) {
                    /** @var StudentResult $r */
                    if ($r->complete) {
                        $counts[$r->grade->letter] = ($counts[$r->grade->letter] ?? 0) + 1;
                    }
                }
            }

            return ['term' => $term->name, 'labels' => array_keys($counts), 'values' => array_values($counts)];
        });
    }

    /** Monthly admission inquiries (AD months, last 12). */
    public function admissions(): ?array
    {
        if (! $this->on('admissions')) {
            return null;
        }

        return $this->cached('admissions', function () {
            $start = today()->startOfMonth()->subMonths(11);
            $byMonth = AdmissionInquiry::where('created_at', '>=', $start)->get(['created_at'])
                ->groupBy(fn ($i) => $i->created_at->format('Y-m'))->map->count();
            $months = collect(CarbonPeriod::create($start, '1 month', today()->startOfMonth()));

            return [
                'labels' => $months->map(fn ($d) => $d->format('M y'))->all(),
                'values' => $months->map(fn ($d) => $byMonth[$d->format('Y-m')] ?? 0)->all(),
            ];
        });
    }

    /** How many families and students use the app. */
    public function appAdoption(): ?array
    {
        if (! $this->on('portal')) {
            return null;
        }

        return $this->cached('app', function () {
            $guardians = Guardian::count();

            return [
                'guardians' => $guardians,
                'with_pin' => Guardian::whereNotNull('app_pin')->count(),
                'active_30d' => Guardian::where('last_app_login_at', '>=', now()->subDays(30))->count(),
                'students_with_pin' => Student::active()->whereNotNull('app_pin')->count(),
            ];
        });
    }

    /** Share of this year's invoiced fees that has been paid, per class. */
    public function feeRateByClass(): ?array
    {
        if (! $this->on('fees') || ! ($year = AcademicYear::current()->first())) {
            return null;
        }

        return $this->cached('fee-rate', function () use ($year) {
            $rows = FeeInvoice::where('fee_invoices.academic_year_id', $year->id)
                ->join('enrollments', 'enrollments.id', '=', 'fee_invoices.enrollment_id')
                ->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
                ->selectRaw('school_classes.name as class, school_classes.sort_order as sort, SUM(fee_invoices.amount + fee_invoices.fine) as billed, SUM(fee_invoices.paid) as paid')
                ->groupBy('school_classes.name', 'school_classes.sort_order')->orderBy('school_classes.sort_order')->get();

            return [
                'labels' => $rows->pluck('class')->all(),
                'values' => $rows->map(fn ($r) => $r->billed > 0 ? round($r->paid / $r->billed * 100, 1) : 0)->all(),
                'billed' => $rows->map(fn ($r) => Money::format((int) $r->billed))->all(),
                'paid' => $rows->map(fn ($r) => Money::format((int) $r->paid))->all(),
            ];
        });
    }

    /**
     * Students who need attention: attendance below 75% over the period (at least 5 days marked),
     * or a failing (NG) overall result in the latest published term.
     *
     * @return list<array{id: int, name: string, class: string, attendance: ?float, grade: ?string, reasons: list<string>}>
     */
    public function atRisk(): array
    {
        if (! $this->on('students')) {
            return [];
        }

        return $this->cached('at-risk', function () {
            $list = [];
            $sections = $this->sectionFilter();
            if ($this->on('attendance')) {
                $rows = StudentAttendance::where('date', '>=', today()->subDays($this->days - 1)->toDateString())
                    ->when($sections !== null, fn ($q) => $q->whereIn('section_id', $sections))
                    ->selectRaw('enrollment_id, COUNT(*) as marked, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as attended', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
                    ->groupBy('enrollment_id')->havingRaw('COUNT(*) >= 5')->get()
                    ->filter(fn ($r) => $r->attended / $r->marked < 0.75);
                $enrollments = Enrollment::with(['student', 'section.schoolClass'])->whereIn('id', $rows->pluck('enrollment_id'))->get()->keyBy('id');
                foreach ($rows as $r) {
                    $e = $enrollments->get($r->enrollment_id);
                    if (! $e?->student || $e->student->status->value !== 'active') {
                        continue;
                    }
                    $pct = round($r->attended / $r->marked * 100, 1);
                    $list[$e->student_id] = ['id' => $e->student_id, 'name' => $e->student->fullName(), 'class' => trim($e->section?->schoolClass?->name.' '.$e->section?->name),
                        'attendance' => $pct, 'grade' => null, 'reasons' => ["Attendance {$pct}%"]];
                }
            }
            $grades = $this->on('exams') && ($year = AcademicYear::current()->first())
                ? ExamTerm::where('academic_year_id', $year->id)->published()->orderByDesc('published_at')->first() : null;
            if ($grades) {
                $sectionIds = Enrollment::where('academic_year_id', $grades->academic_year_id)->distinct()->pluck('section_id')
                    ->when($sections !== null, fn ($c) => $c->intersect($sections));
                foreach (Section::with('schoolClass')->whereIn('id', $sectionIds)->get() as $section) {
                    foreach ($this->results->forTerm($grades, $section)['results'] as $r) {
                        if (! $r->complete || $r->passed()) {
                            continue;
                        }
                        $sid = $r->enrollment->student_id;
                        $list[$sid] ??= ['id' => $sid, 'name' => $r->enrollment->student?->fullName(), 'class' => trim($section->schoolClass?->name.' '.$section->name), 'attendance' => null, 'grade' => null, 'reasons' => []];
                        $list[$sid]['grade'] = $r->grade->letter;
                        $list[$sid]['reasons'][] = "Not graded in {$grades->name}";
                    }
                }
            }

            return collect($list)->sortBy(fn ($s) => $s['attendance'] ?? 101)->values()->take(100)->all();
        });
    }
}
