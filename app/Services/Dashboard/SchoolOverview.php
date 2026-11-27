<?php

namespace App\Services\Dashboard;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Services\Attendance\AttendanceService;
use App\Services\Fees\BsCalendar;
use App\Services\ModuleManager;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * The school's headline figures for the dashboard: students, today's attendance, fee collection and dues, each
 * with a short trend, plus the two dashboard charts. A figure is null when its module is off.
 *
 * Today's numbers are always live (an admin who has just collected a fee sees it at once); the days before
 * today in the trends are cached for 10 minutes per school, since they only change when old records are edited.
 * Money is in paisa.
 */
class SchoolOverview
{
    /** School days in the attendance chart, and calendar days in the fee chart. */
    public const ATTENDANCE_DAYS = 14;

    public const FEE_DAYS = 30;

    private const CACHE_SECONDS = 600;

    public function __construct(private ModuleManager $modules, private AttendanceService $attendance) {}

    /**
     * Active students, with this year's admissions and the split by gender.
     *
     * @return array{active: int, admittedThisYear: ?int, year: ?string, girls: int, boys: int}|null
     */
    public function students(): ?array
    {
        if (! $this->modules->enabled('students')) {
            return null;
        }

        $byGender = Student::active()->toBase()->selectRaw('gender, COUNT(*) as total')->groupBy('gender')->pluck('total', 'gender');
        $year = AcademicYear::current()->first();

        return [
            'active' => (int) $byGender->sum(),
            'admittedThisYear' => $year ? Student::active()->where('admitted_on', '>=', $year->starts_on->toDateString())->count() : null,
            'year' => $year?->name,
            'girls' => (int) ($byGender['female'] ?? 0),
            'boys' => (int) ($byGender['male'] ?? 0),
        ];
    }

    /**
     * Today's attendance: share of marked students present (or late), how many sections still have to be
     * marked, and the last school days' percentages for the sparkline.
     *
     * @return array{holiday: ?string, percent: ?float, present: int, marked: int, sections: int, sectionsMarked: int, change: ?float, trend: list<float>}|null
     */
    public function attendance(): ?array
    {
        if (! $this->modules->enabled('attendance')) {
            return null;
        }

        $today = $this->attendanceOn(today());
        $year = $this->attendance->yearFor(today());
        $sectionsWithStudents = $year
            ? Enrollment::inYear($year)->whereHas('student', fn ($q) => $q->active())->distinct()->pluck('section_id')
            : collect();
        $sectionsMarked = StudentAttendance::whereDate('date', today()->toDateString())->whereIn('section_id', $sectionsWithStudents)
            ->distinct()->count('section_id');
        $trend = $this->attendanceTrend();
        $values = $trend['values'] ?? [];
        $percent = $today['marked'] ? round($today['present'] / $today['marked'] * 100, 1) : null;
        // Compared with the school day before today (once today is marked, it is the trend's last value).
        $previous = $percent !== null ? ($values[count($values) - 2] ?? null) : null;

        return [
            'holiday' => $this->attendance->holidayOn(today()),
            'percent' => $percent,
            'present' => $today['present'],
            'marked' => $today['marked'],
            'sections' => $sectionsWithStudents->count(),
            'sectionsMarked' => $sectionsMarked,
            'change' => $percent !== null && $previous !== null ? round($percent - $previous, 1) : null,
            'trend' => array_slice($values, -7),
        ];
    }

    /**
     * Fee collection: today, this BS month, and daily totals of the last two weeks for the sparkline.
     *
     * @return array{today: int, receipts: int, month: int, monthLabel: string, trend: list<int>}|null
     */
    public function fees(): ?array
    {
        if (! $this->modules->enabled('fees')) {
            return null;
        }

        $today = FeePayment::counted()->whereDate('paid_on', today()->toDateString())
            ->toBase()->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as receipts')->first();
        [$year, $month] = $this->attendance->currentBsMonth();
        $range = BsCalendar::monthRange($year, $month);
        $monthTotal = $range ? (int) FeePayment::counted()->whereBetween('paid_on', [$range[0]->toDateString(), $range[1]->toDateString().' 23:59:59'])->sum('amount') : 0;
        $trend = $this->feeTrend();

        return [
            'today' => (int) $today->total,
            'receipts' => (int) $today->receipts,
            'month' => $monthTotal,
            'monthLabel' => BsCalendar::monthLabel($year, $month),
            'trend' => array_map(fn ($rupees) => (int) round($rupees * 100), array_slice($trend['values'], -14)),
        ];
    }

    /**
     * What is still owed, how much of it is past its due date, and the share of this year's billing paid so far.
     *
     * @return array{outstanding: int, overdue: int, studentsOwing: int, billed: int, paid: int, collectedPercent: ?float}|null
     */
    public function dues(): ?array
    {
        if (! $this->modules->enabled('fees')) {
            return null;
        }

        $owed = FeeInvoice::outstanding()->toBase()
            ->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as due, COUNT(DISTINCT student_id) as students')
            ->selectRaw('COALESCE(SUM(CASE WHEN due_on < ? THEN amount + fine - paid ELSE 0 END), 0) as overdue', [today()->toDateString()])
            ->first();
        $year = AcademicYear::current()->first();
        $billing = $year
            ? FeeInvoice::where('academic_year_id', $year->id)->toBase()->selectRaw('COALESCE(SUM(amount + fine), 0) as billed, COALESCE(SUM(paid), 0) as paid')->first()
            : null;
        $billed = (int) ($billing->billed ?? 0);

        return [
            'outstanding' => (int) $owed->due,
            'overdue' => (int) $owed->overdue,
            'studentsOwing' => (int) $owed->students,
            'billed' => $billed,
            'paid' => (int) ($billing->paid ?? 0),
            'collectedPercent' => $billed > 0 ? round(($billing->paid ?? 0) / $billed * 100, 1) : null,
        ];
    }

    /**
     * Attendance % on each of the last school days that have records (today included once marked).
     *
     * @return array{labels: list<string>, values: list<float>, dates: list<string>}|null
     */
    public function attendanceTrend(): ?array
    {
        if (! $this->modules->enabled('attendance')) {
            return null;
        }

        $days = Cache::remember(school_cache_key('dashboard:attendance-days:'.today()->toDateString()), self::CACHE_SECONDS, fn () => StudentAttendance::query()
            ->where('date', '>=', today()->subDays(60)->toDateString())->where('date', '<', today()->toDateString())
            ->toBase()->selectRaw('DATE(date) as day, COUNT(*) as marked, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as present', $this->presentStatuses())
            ->groupBy('day')->orderByDesc('day')->limit(self::ATTENDANCE_DAYS)->get()
            ->map(fn ($row) => ['day' => (string) $row->day, 'marked' => (int) $row->marked, 'present' => (int) $row->present])
            ->reverse()->values()->all());

        $today = $this->attendanceOn(today());
        if ($today['marked'] > 0) {
            $days[] = ['day' => today()->toDateString(), ...$today];
            $days = array_slice($days, -self::ATTENDANCE_DAYS);
        }

        return [
            'labels' => array_map(fn (array $d) => $this->shortBsLabel(Carbon::parse($d['day'])), $days),
            'values' => array_map(fn (array $d) => round($d['present'] / max(1, $d['marked']) * 100, 1), $days),
            'dates' => array_map(fn (array $d) => $this->longLabel(Carbon::parse($d['day'])), $days),
        ];
    }

    /**
     * Approved fee payments per day for the last 30 days, in rupees (days without payments are 0).
     *
     * @return array{labels: list<string>, values: list<float>, dates: list<string>, total: int}|null
     */
    public function feeTrend(): ?array
    {
        if (! $this->modules->enabled('fees')) {
            return null;
        }

        $from = today()->subDays(self::FEE_DAYS - 1);
        $past = Cache::remember(school_cache_key('dashboard:fee-days:'.today()->toDateString()), self::CACHE_SECONDS, fn () => FeePayment::counted()
            ->where('paid_on', '>=', $from->toDateString())->where('paid_on', '<', today()->toDateString())
            ->toBase()->selectRaw('DATE(paid_on) as day, SUM(amount) as total')->groupBy('day')->pluck('total', 'day')
            ->mapWithKeys(fn ($total, $day) => [substr((string) $day, 0, 10) => (int) $total])->all());
        $past[today()->toDateString()] = (int) FeePayment::counted()->whereDate('paid_on', today()->toDateString())->sum('amount');

        $days = collect(range(0, self::FEE_DAYS - 1))->map(fn (int $offset) => $from->copy()->addDays($offset));

        return [
            'labels' => $days->map(fn (Carbon $day) => $this->shortBsLabel($day))->all(),
            'values' => $days->map(fn (Carbon $day) => round(($past[$day->toDateString()] ?? 0) / 100, 2))->all(),
            'dates' => $days->map(fn (Carbon $day) => $this->longLabel($day))->all(),
            'total' => (int) array_sum($past),
        ];
    }

    /** @return array{present: int, marked: int} */
    private function attendanceOn(Carbon $date): array
    {
        $row = StudentAttendance::whereDate('date', $date->toDateString())->toBase()
            ->selectRaw('COUNT(*) as marked, COALESCE(SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END), 0) as present', $this->presentStatuses())
            ->first();

        return ['present' => (int) $row->present, 'marked' => (int) $row->marked];
    }

    /** @return list<string> statuses that count as attending */
    private function presentStatuses(): array
    {
        return [AttendanceStatus::Present->value, AttendanceStatus::Late->value];
    }

    /** "11 Man" for chart axes (BS day and month). */
    private function shortBsLabel(Carbon $day): string
    {
        $parts = BsCalendar::parts($day);

        return $parts ? $parts[2].' '.mb_substr(BsCalendar::monthName($parts[1]), 0, 3) : $day->format('j M');
    }

    /** "11 Mangsir 2083 (27 Nov)" for tooltips and the data table. */
    private function longLabel(Carbon $day): string
    {
        $bs = NepaliDate::bs($day, 'j F Y', app()->getLocale() === 'ne' ? 'np' : 'en');

        return $bs ? $bs.' ('.$day->format('j M').')' : $day->format('j M Y');
    }
}
