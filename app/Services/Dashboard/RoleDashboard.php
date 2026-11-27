<?php

namespace App\Services\Dashboard;

use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Mark;
use App\Models\StaffMember;
use App\Models\StudentAttendance;
use App\Models\SubjectTeacher;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Exams\Electives;
use App\Services\Exams\ExamAccess;
use App\Services\Leave\LeaveService;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * The "what needs me today" part of the dashboard, per role. Only modules the school has, and only
 * actions the user may take, are included; every link points at a page the user can open.
 */
class RoleDashboard
{
    public function __construct(
        private ModuleManager $modules,
        private Roster $roster,
        private AttendanceService $attendance,
        private ExamAccess $exams,
        private LeaveService $leave,
        private Electives $electives,
    ) {}

    /**
     * A teacher's day: registers still to take, marks still to enter, today's periods, leave to decide.
     *
     * @return array{holiday: ?string, attendance: ?Collection, marks: ?Collection, timetable: ?Collection, leave: ?int, sms: bool}
     */
    public function teacher(User $user): array
    {
        $holiday = $this->modules->enabled('attendance') ? $this->attendance->holidayOn(today()) : null;

        return [
            'holiday' => $holiday,
            'attendance' => $this->modules->enabled('attendance') && $holiday === null ? $this->registersToTake($user) : null,
            'marks' => $this->modules->enabled('exams') && $user->can('enter-marks') ? $this->marksToEnter($user) : null,
            'timetable' => $this->modules->enabled('timetable') && $user->can('view-timetable') ? $this->periodsToday($user) : null,
            'leave' => $this->modules->enabled('attendance') ? $this->leave->reviewable($user)->pending()->count() : null,
            // Class teachers may text their own sections' parents (gate send-sms).
            'sms' => $this->modules->enabled('messaging') && $user->can('send-sms'),
        ];
    }

    /**
     * The fee counter's day: money taken today, deposits waiting for approval, what is still owed.
     *
     * @return array{collected: int, receipts: int, mine: int, pendingDeposits: int, outstanding: int, overdue: int, studentsOwing: int}|null
     */
    public function accountant(User $user): ?array
    {
        if (! $this->modules->enabled('fees') || ! $user->can('manage-fees')) {
            return null;
        }

        $today = FeePayment::counted()->whereDate('paid_on', today());
        $owed = FeeInvoice::outstanding();

        return [
            'collected' => (int) (clone $today)->sum('amount'),
            'receipts' => (clone $today)->count(),
            'mine' => (int) (clone $today)->where('received_by', $user->id)->sum('amount'),
            'pendingDeposits' => FeePayment::where('status', 'valid')->where('approval', 'pending')->count(),
            'outstanding' => (int) (clone $owed)->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as due')->value('due'),
            'overdue' => (int) (clone $owed)->where('due_on', '<', today()->toDateString())->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as due')->value('due'),
            'studentsOwing' => (clone $owed)->distinct()->count('student_id'),
        ];
    }

    /**
     * For school admins: things waiting on someone today.
     *
     * @return list<array{label: string, count: int, url: string}>
     */
    public function adminAttention(User $user): array
    {
        $items = [];

        if ($this->modules->enabled('attendance') && $this->attendance->holidayOn(today()) === null) {
            $missing = $this->registersToTake($user)?->count() ?? 0;
            $items[] = ['label' => __('Sections without attendance today'), 'count' => $missing, 'url' => route('admin.attendance.index')];
        }
        if ($this->modules->enabled('attendance')) {
            $items[] = ['label' => __('Leave requests to decide'), 'count' => $this->leave->reviewable($user)->pending()->count(), 'url' => route('admin.attendance.leave.index')];
        }
        if ($this->modules->enabled('fees') && Route::has('admin.fees.receipts.index')) {
            $items[] = [
                'label' => __('Bank deposits to approve'),
                'count' => FeePayment::where('status', 'valid')->where('approval', 'pending')->count(),
                'url' => route('admin.fees.receipts.index', ['state' => 'pending']),
            ];
        }

        return $items;
    }

    /**
     * Sections the user may mark that have active students but no attendance saved for today.
     *
     * @return Collection<int, array{label: string, students: int, url: string}>|null
     */
    private function registersToTake(User $user): ?Collection
    {
        $year = $this->attendance->yearFor(today());
        if (! $year || ! $user->hasRole(Role::SchoolAdmin, Role::Teacher)) {
            return $year ? collect() : null;
        }

        $sections = $this->roster->sectionsFor($user);
        $ids = $sections->pluck('id');
        $sizes = Enrollment::inYear($year)->whereIn('section_id', $ids)->whereHas('student', fn ($q) => $q->active())
            ->selectRaw('section_id, count(*) as total')->groupBy('section_id')->toBase()->pluck('total', 'section_id');
        $marked = StudentAttendance::whereDate('date', today()->toDateString())->whereIn('section_id', $ids)
            ->distinct()->pluck('section_id')->flip();

        return $sections
            ->filter(fn ($section) => ($sizes[$section->id] ?? 0) > 0 && ! $marked->has($section->id))
            ->map(fn ($section) => [
                'label' => $section->label(),
                'students' => (int) $sizes[$section->id],
                'url' => route('admin.attendance.sections.edit', [$section, 'date' => today()->toDateString()]),
            ])->values();
    }

    /**
     * (exam, subject, section) combinations assigned to the teacher where not every student taking the subject has complete marks,
     * for exams of the current year that have started and are not published.
     *
     * @return Collection<int, array{label: string, entered: int, students: int, url: string}>
     */
    private function marksToEnter(User $user): Collection
    {
        $year = $this->roster->currentYear();
        $assignments = $year ? $this->exams->assignmentsFor($user, $year) : collect();
        if (! $year || $assignments === null || $assignments->isEmpty()) {
            return collect(); // admins enter marks for everyone; their list would be the whole school
        }

        $terms = ExamTerm::where('academic_year_id', $year->id)->whereNull('published_at')
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', today()->toDateString()))
            ->ordered()->get();
        if ($terms->isEmpty()) {
            return collect();
        }

        $assignments->load(['subject', 'section.schoolClass']);
        // Students who take each subject (an elective only its takers), as on the marks entry grid.
        $sectionEnrollments = $assignments->pluck('section')->filter()->unique('id')
            ->mapWithKeys(fn ($section) => [$section->id => $this->roster->enrollmentsIn($section, $year)]);
        $takers = $assignments->mapWithKeys(fn (SubjectTeacher $a) => ["{$a->subject_id}-{$a->section_id}" => $a->subject
            ? $this->electives->takers($a->subject, $sectionEnrollments[$a->section_id] ?? collect())->pluck('id')->flip()
            : collect()]);
        $marks = Mark::whereIn('exam_term_id', $terms->pluck('id'))->whereIn('subject_id', $assignments->pluck('subject_id'))
            ->whereIn('enrollment_id', $sectionEnrollments->flatten()->pluck('id'))
            ->get()->groupBy(fn (Mark $m) => "{$m->exam_term_id}-{$m->subject_id}");

        return $terms->flatMap(fn (ExamTerm $term) => $assignments->map(function (SubjectTeacher $a) use ($term, $takers, $marks) {
            $students = $takers["{$a->subject_id}-{$a->section_id}"] ?? collect();
            $done = ($marks["{$term->id}-{$a->subject_id}"] ?? collect())
                ->filter(fn (Mark $m) => $students->has($m->enrollment_id) && $m->isCompleteFor($a->subject))->count();

            return $students->isNotEmpty() && $done < $students->count() ? [
                'label' => "{$term->name} · {$a->subject?->name} · {$a->section?->label()}",
                'entered' => $done,
                'students' => $students->count(),
                'url' => route('admin.exams.marks.edit', ['term' => $term->id, 'section' => $a->section_id, 'subject' => $a->subject_id]),
            ] : null;
        }))->filter()->values();
    }

    /** @return Collection<int, TimetableSlot> the teacher's periods today (none on Saturday) */
    private function periodsToday(User $user): Collection
    {
        $year = $this->roster->currentYear();
        $staffId = StaffMember::where('user_id', $user->id)->value('id');
        $day = today()->dayOfWeek + 1; // TimetableSlot: 1 = Sunday … 6 = Friday
        if (! $year || ! $staffId || ! array_key_exists($day, TimetableSlot::DAYS)) {
            return collect();
        }

        return TimetableSlot::where('staff_id', $staffId)->where('academic_year_id', $year->id)->where('day_of_week', $day)
            ->with(['subject', 'section.schoolClass'])->orderBy('period_number')->get();
    }
}
