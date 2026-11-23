<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Holiday;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use App\Support\SchoolWeek;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rules of the attendance module (docs/06-ATTENDANCE.md):
 *  - Weekly days off come from the school's settings (App\Support\SchoolWeek, Saturday by default);
 *    other holidays come from the holidays table.
 *  - Admins mark any section; teachers only sections the Roster gives them; accountants only read.
 *  - Days older than lockDays() are locked for everyone except school admins.
 */
class AttendanceService
{
    public const DEFAULT_LOCK_DAYS = 7;

    /** BS month names (index 1–12). */
    public const BS_MONTHS = [1 => 'Baisakh', 'Jestha', 'Asar', 'Shrawan', 'Bhadra', 'Asoj', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];

    public function __construct(private Roster $roster, private AuditLogger $audit) {}

    public function lockDays(): int
    {
        return max(0, (int) setting('attendance_lock_days', self::DEFAULT_LOCK_DAYS));
    }

    public function isLocked(Carbon $date, User $user): bool
    {
        if ($user->isSchoolAdmin()) {
            return false;
        }

        return $date->copy()->startOfDay()->lt(today()->subDays($this->lockDays()));
    }

    public function canView(User $user, Section $section): bool
    {
        return $user->is_active && $this->roster->canAccessSection($user, $section);
    }

    public function canMark(User $user, Section $section): bool
    {
        return $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Teacher)
            && $this->roster->canAccessSection($user, $section);
    }

    /** A weekly day off ("Saturday"), a holiday title, or null for a school day. */
    public function holidayOn(Carbon $date): ?string
    {
        if (SchoolWeek::isOff($date)) {
            return SchoolWeek::offDayName($date);
        }

        return Holiday::whereDate('date', $date->toDateString())->value('title');
    }

    /** @return array<string, string> Y-m-d => title, including weekly days off */
    public function holidaysBetween(Carbon $from, Carbon $to): array
    {
        $days = Holiday::where('date', '>=', $from->toDateString())->where('date', '<', $to->copy()->addDay()->toDateString())->get()
            ->mapWithKeys(fn (Holiday $h) => [$h->date->toDateString() => $h->title])->all();

        $off = SchoolWeek::offDays();
        foreach (CarbonPeriod::create($from, $to) as $day) {
            if (in_array($day->dayOfWeek, $off, true)) {
                $days[$day->toDateString()] ??= SchoolWeek::offDayName($day);
            }
        }

        return $days;
    }

    /** The academic year containing the date, else the current year. */
    public function yearFor(Carbon $date): ?AcademicYear
    {
        return AcademicYear::whereDate('starts_on', '<=', $date->toDateString())
            ->whereDate('ends_on', '>=', $date->toDateString())->first()
            ?? $this->roster->currentYear();
    }

    /** @return Collection<int, Enrollment> active students of the section in that year, by roll */
    public function enrollments(Section $section, AcademicYear $year): Collection
    {
        return $this->roster->enrollmentsIn($section, $year);
    }

    /** @return Collection<int, StudentAttendance> keyed by enrollment_id */
    public function recordsFor(Section $section, Carbon $date): Collection
    {
        return StudentAttendance::where('section_id', $section->id)->whereDate('date', $date->toDateString())
            ->get()->keyBy('enrollment_id');
    }

    /**
     * Save a section's day. $entries = [enrollment_id => ['status' => ..., 'remark' => ...]].
     * Unknown enrollments are ignored. Changes to existing records are audited.
     *
     * @return array{created: int, changed: int, newly_absent: list<int>} newly_absent = enrollment ids that just became absent
     */
    public function saveSection(Section $section, AcademicYear $year, Carbon $date, array $entries, User $user): array
    {
        $enrollments = $this->enrollments($section, $year)->keyBy('id');
        $existing = $this->recordsFor($section, $date);
        $created = 0;
        $changes = [];
        $newlyAbsent = [];

        DB::transaction(function () use ($entries, $enrollments, $existing, $section, $year, $date, $user, &$created, &$changes, &$newlyAbsent) {
            foreach ($entries as $enrollmentId => $entry) {
                if (! $enrollments->has((int) $enrollmentId)) {
                    continue;
                }
                $status = AttendanceStatus::from($entry['status']);
                $remark = filled($entry['remark'] ?? null) ? trim($entry['remark']) : null;
                $record = $existing->get((int) $enrollmentId);
                if ($status === AttendanceStatus::Absent && $record?->status !== AttendanceStatus::Absent) {
                    $newlyAbsent[] = (int) $enrollmentId;
                }

                if (! $record) {
                    StudentAttendance::create([
                        'enrollment_id' => (int) $enrollmentId, 'section_id' => $section->id, 'academic_year_id' => $year->id,
                        'date' => $date->toDateString(), 'status' => $status, 'remark' => $remark, 'marked_by' => $user->id,
                    ]);
                    $created++;

                    continue;
                }

                if ($record->status !== $status || $record->remark !== $remark) {
                    $changes[] = ['enrollment_id' => (int) $enrollmentId, 'from' => $record->status->value, 'to' => $status->value];
                    $record->update(['status' => $status, 'remark' => $remark, 'marked_by' => $user->id]);
                }
            }
        });

        if ($created) {
            $this->audit->log('attendance.marked', $section, ['date' => $date->toDateString(), 'count' => $created]);
        }
        if ($changes) {
            $this->audit->log('attendance.updated', $section, ['date' => $date->toDateString(), 'changes' => $changes]);
        }

        return ['created' => $created, 'changed' => count($changes), 'newly_absent' => $newlyAbsent];
    }

    /** First and last AD day of a BS month; null if outside the converter's range. */
    public function bsMonthRange(int $year, int $month): ?array
    {
        if ($month < 1 || $month > 12) {
            return null;
        }
        $start = NepaliDate::toAd(sprintf('%04d-%02d-01', $year, $month));
        $next = $month === 12 ? NepaliDate::toAd(sprintf('%04d-01-01', $year + 1)) : NepaliDate::toAd(sprintf('%04d-%02d-01', $year, $month + 1));

        return $start && $next ? [$start, $next->copy()->subDay()] : null;
    }

    /** Current BS [year, month]. */
    public function currentBsMonth(): array
    {
        [$y, $m] = array_map('intval', explode('-', (string) NepaliDate::bs(today(), 'Y-m')));

        return [$y, $m];
    }

    /**
     * Monthly register of a section for a BS month.
     *
     * @return array{days: list<array{date: Carbon, bs_day: int, holiday: ?string}>, rows: list<array{enrollment: Enrollment, cells: array<string, ?AttendanceStatus>, totals: array<string, int>}>, school_days: int}|null
     */
    public function register(Section $section, int $bsYear, int $bsMonth): ?array
    {
        $range = $this->bsMonthRange($bsYear, $bsMonth);
        if (! $range) {
            return null;
        }
        [$from, $to] = $range;
        $holidays = $this->holidaysBetween($from, $to);

        $days = [];
        foreach (CarbonPeriod::create($from, $to) as $i => $day) {
            $days[] = ['date' => $day->copy(), 'bs_day' => $i + 1, 'holiday' => $holidays[$day->toDateString()] ?? null];
        }

        $records = StudentAttendance::where('section_id', $section->id)
            ->where('date', '>=', $from->toDateString())->where('date', '<', $to->copy()->addDay()->toDateString())->get()
            ->groupBy('enrollment_id');

        $year = $this->yearFor($from);
        $enrollments = $year ? $this->roster->enrollmentsIn($section, $year, includeInactive: true) : collect();

        $rows = $enrollments->map(function (Enrollment $enrollment) use ($records, $days) {
            $byDate = ($records->get($enrollment->id) ?? collect())->keyBy(fn ($r) => $r->date->toDateString());
            $cells = [];
            $totals = array_fill_keys(array_column(AttendanceStatus::cases(), 'value'), 0);
            foreach ($days as $day) {
                $status = $byDate->get($day['date']->toDateString())?->status;
                $cells[$day['date']->toDateString()] = $status;
                if ($status) {
                    $totals[$status->value]++;
                }
            }

            return ['enrollment' => $enrollment, 'cells' => $cells, 'totals' => $totals];
        })->values()->all();

        return [
            'days' => $days,
            'rows' => $rows,
            'school_days' => count(array_filter($days, fn ($d) => $d['holiday'] === null && $d['date']->lte(today()))),
        ];
    }

    /**
     * Per-student summary for each enrollment (newest year first).
     *
     * @return list<array{year: string, section: string, totals: array<string, int>, marked: int, percent: ?float}>
     */
    public function studentSummary(Student $student): array
    {
        $enrollmentIds = Enrollment::where('student_id', $student->id)->pluck('id');
        if ($enrollmentIds->isEmpty()) {
            return [];
        }

        $counts = StudentAttendance::whereIn('enrollment_id', $enrollmentIds)
            ->selectRaw('enrollment_id, status, count(*) as total')->groupBy('enrollment_id', 'status')->toBase()->get()
            ->groupBy('enrollment_id');

        return Enrollment::whereIn('id', $enrollmentIds)->with(['academicYear', 'section.schoolClass'])->get()
            ->sortByDesc(fn ($e) => $e->academicYear->starts_on)
            ->filter(fn ($e) => $counts->has($e->id))
            ->map(function (Enrollment $e) use ($counts) {
                $totals = array_fill_keys(array_column(AttendanceStatus::cases(), 'value'), 0);
                foreach ($counts->get($e->id) as $row) {
                    $totals[$row->status] = (int) $row->total;
                }
                $marked = array_sum($totals);
                $attended = $totals['present'] + $totals['late'];

                return [
                    'year' => $e->academicYear->name,
                    'section' => $e->section->label(),
                    'totals' => $totals,
                    'marked' => $marked,
                    'percent' => $marked ? round($attended / $marked * 100, 1) : null,
                ];
            })->values()->all();
    }
}
