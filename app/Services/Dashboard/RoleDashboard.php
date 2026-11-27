<?php

namespace App\Services\Dashboard;

use App\Enums\Fees\PaymentMethod;
use App\Enums\InquiryStatus;
use App\Enums\Role;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Conversation;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Homework;
use App\Models\Mark;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\SubjectTeacher;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Exams\Electives;
use App\Services\Exams\ExamAccess;
use App\Services\Exams\MissingMarks;
use App\Services\Fees\BsCalendar;
use App\Services\Leave\LeaveService;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * The "what needs me today" part of the dashboard, per role. Only modules the school has, and only
 * actions the user may take, are included; every link points at a page the user can open.
 */
class RoleDashboard
{
    /** Homework due within this many days shows on a teacher's dashboard. */
    public const HOMEWORK_DAYS_AHEAD = 3;

    /** @var array<int, Collection<int, array{label: string, students: int, url: string}>|null> per user, for this request */
    private array $registers = [];

    /** @var array<int, ?int> staff record id per user, for this request */
    private array $staffIds = [];

    public function __construct(
        private ModuleManager $modules,
        private Roster $roster,
        private AttendanceService $attendance,
        private ExamAccess $exams,
        private LeaveService $leave,
        private Electives $electives,
        private MissingMarks $missingMarks,
    ) {}

    /**
     * A teacher's day: registers still to take, marks still to enter, today's periods (with the one going on
     * now, or the next one), homework of theirs falling due, leave to decide and unread parent messages.
     *
     * @return array{holiday: ?string, attendance: ?Collection, marks: ?Collection, timetable: ?Collection, currentPeriod: ?int, homework: ?Collection, leave: ?int, messages: ?int, sms: bool}
     */
    public function teacher(User $user): array
    {
        $holiday = $this->modules->enabled('attendance') ? $this->attendance->holidayOn(today()) : null;
        $timetable = $this->modules->enabled('timetable') && $user->can('view-timetable') ? $this->periodsToday($user) : null;

        return [
            'holiday' => $holiday,
            'attendance' => $this->modules->enabled('attendance') && $holiday === null ? $this->registersToTake($user) : null,
            'marks' => $this->modules->enabled('exams') && $user->can('enter-marks') ? $this->marksToEnter($user) : null,
            'timetable' => $timetable,
            'currentPeriod' => $timetable ? $this->currentPeriodId($timetable) : null,
            'homework' => $this->modules->enabled('homework') && $user->can('manage-homework') ? $this->homeworkDueSoon($user) : null,
            'leave' => $this->modules->enabled('attendance') ? $this->leave->reviewable($user)->pending()->count() : null,
            'messages' => $this->modules->enabled('portal') && $user->can('use-messages') ? $this->unreadMessages($user) : null,
            // Class teachers may text their own sections' parents (gate send-sms).
            'sms' => $this->modules->enabled('messaging') && $user->can('send-sms'),
        ];
    }

    /**
     * The fee counter's day: money taken today (and by method), this BS month, deposits waiting for approval,
     * what is still owed and by whom most.
     *
     * @return array{collected: int, receipts: int, mine: int, byMethod: list<array{method: string, amount: int, receipts: int}>, month: int, monthLabel: string, pendingDeposits: int, pending: Collection, outstanding: int, overdue: int, studentsOwing: int, topDues: Collection}|null
     */
    public function accountant(User $user): ?array
    {
        if (! $this->modules->enabled('fees') || ! $user->can('manage-fees')) {
            return null;
        }

        $today = FeePayment::counted()->whereDate('paid_on', today()->toDateString());
        $owed = FeeInvoice::outstanding();
        $byMethod = (clone $today)->toBase()->selectRaw('method, COALESCE(SUM(amount), 0) as total, COUNT(*) as receipts')
            ->groupBy('method')->orderByDesc('total')->get();
        [$year, $month] = $this->attendance->currentBsMonth();
        $range = BsCalendar::monthRange($year, $month);
        $pending = FeePayment::where('status', 'valid')->where('approval', 'pending');

        return [
            'collected' => (int) $byMethod->sum('total'),
            'receipts' => (int) $byMethod->sum('receipts'),
            'mine' => (int) (clone $today)->where('received_by', $user->id)->sum('amount'),
            'byMethod' => $byMethod->map(fn ($row) => [
                'method' => PaymentMethod::tryFrom((string) $row->method)?->shortLabel() ?? (string) $row->method,
                'amount' => (int) $row->total,
                'receipts' => (int) $row->receipts,
            ])->values()->all(),
            'month' => $range ? (int) FeePayment::counted()->whereBetween('paid_on', [$range[0]->toDateString(), $range[1]->toDateString().' 23:59:59'])->sum('amount') : 0,
            'monthLabel' => BsCalendar::monthLabel($year, $month),
            'pendingDeposits' => (clone $pending)->count(),
            'pending' => (clone $pending)->with('student:id,first_name,last_name')->latest('id')->limit(5)
                ->get(['id', 'student_id', 'receipt_no', 'amount', 'method', 'paid_on']),
            'outstanding' => (int) (clone $owed)->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as due')->value('due'),
            'overdue' => (int) (clone $owed)->where('due_on', '<', today()->toDateString())->selectRaw('COALESCE(SUM(amount + fine - paid), 0) as due')->value('due'),
            'studentsOwing' => (clone $owed)->distinct()->count('student_id'),
            'topDues' => $this->topDues(),
        ];
    }

    /**
     * Things waiting on someone, with counts and where to deal with them. Each item needs its module and the
     * user's permission; items with nothing waiting are kept (count 0) so the view decides what to show.
     *
     * @return list<array{key: string, label: string, count: int, url: string, icon: string}>
     */
    public function needsAttention(User $user): array
    {
        $items = [];
        $attendanceOn = $this->modules->enabled('attendance');

        if ($this->modules->enabled('fees') && $user->can('administer-fees') && Route::has('admin.fees.receipts.index')) {
            $items[] = $this->item('deposits', __('Bank deposits to approve'), FeePayment::where('status', 'valid')->where('approval', 'pending')->count(),
                route('admin.fees.receipts.index', ['state' => 'pending']), 'building-library');
        }
        if ($attendanceOn && $user->can('view-students')) {
            $items[] = $this->item('leave', __('Leave requests to decide'), $this->leave->reviewable($user)->pending()->count(),
                route('admin.attendance.leave.index'), 'document-text');
        }
        if ($attendanceOn && $this->attendance->holidayOn(today()) === null && $user->hasRole(Role::SchoolAdmin, Role::Teacher)) {
            $items[] = $this->item('registers', __('Sections without attendance today'), $this->registersToTake($user)?->count() ?? 0,
                route('admin.attendance.index'), 'calendar-days');
        }
        if ($this->modules->enabled('exams') && $user->can('manage-exams')) {
            $items[] = $this->item('marks', __('Exam terms with marks missing'), $this->termsWithMissingMarks(),
                route('admin.exams.index'), 'clipboard-document-check');
        }
        if ($this->modules->enabled('portal') && $user->can('use-messages')) {
            $items[] = $this->item('messages', __('Unread parent messages'), $this->unreadMessages($user),
                route('admin.messages.index'), 'chat-bubble-left-right');
        }
        if ($user->can('manage-content')) {
            if ($this->modules->enabled('admissions')) {
                $items[] = $this->item('admissions', __('New admission inquiries'), AdmissionInquiry::where('status', InquiryStatus::New)->count(),
                    route('admin.admission-inquiries.index'), 'inbox-arrow-down');
            }
            $items[] = $this->item('contact', __('New contact messages'), ContactInquiry::where('status', InquiryStatus::New)->count(),
                route('admin.contact-inquiries.index'), 'envelope');
        }

        return $items;
    }

    /**
     * Big shortcuts for the day's most common jobs, filtered by the school's modules and the user's permissions.
     *
     * @return list<array{key: string, label: string, url: string, icon: string}>
     */
    public function quickActions(User $user): array
    {
        $teaches = $user->hasRole(Role::SchoolAdmin, Role::Teacher);
        $candidates = [
            ['admit', 'Admit student', 'admin.students.create', 'students', $user->can('manage-students'), 'user-plus'],
            ['attendance', 'Take attendance', 'admin.attendance.index', 'attendance', $teaches, 'clipboard-document-check'],
            ['fee', 'Collect fee', 'admin.fees.index', 'fees', $user->can('manage-fees'), 'banknotes'],
            ['marks', 'Enter marks', 'admin.exams.marks.edit', 'exams', $user->can('enter-marks'), 'pencil-square'],
            ['homework', 'Add homework', 'admin.homework.create', 'homework', $user->can('manage-homework'), 'book-open'],
            ['notice', 'New notice', 'admin.notices.create', 'notices', $user->can('manage-content'), 'megaphone'],
            ['sms', 'Send SMS', 'admin.messaging.compose', 'messaging', $user->can('send-sms'), 'paper-airplane'],
            ['staff', 'Add staff', 'admin.staff.create', 'staff', $user->can('manage-staff'), 'briefcase'],
            ['expense', 'Record expense', 'admin.expenses.create', 'expenses', $user->can('manage-expenses'), 'receipt-percent'],
            ['receipts', 'Receipts', 'admin.fees.receipts.index', 'fees', $user->can('manage-fees') && ! $user->isSchoolAdmin(), 'document-text'],
            ['dues', 'Outstanding dues', 'admin.fees.reports.dues', 'fees', $user->can('manage-fees') && ! $user->isSchoolAdmin(), 'scale'],
            ['cash-book', 'Cash book', 'admin.fees.reports.cash-book', 'fees', $user->can('manage-fees') && ! $user->isSchoolAdmin(), 'calculator'],
            ['news', 'Write news', 'admin.news.create', 'news', $user->can('manage-content'), 'newspaper'],
            ['event', 'Add an event', 'admin.events.create', 'events', $user->can('manage-content') && ! $user->isSchoolAdmin(), 'calendar-days'],
            ['album', 'Create a photo album', 'admin.gallery.create', 'gallery', $user->can('manage-content') && ! $user->isSchoolAdmin(), 'photo'],
        ];

        return collect($candidates)
            ->filter(fn (array $action) => $action[4] && $this->modules->enabled($action[3]) && Route::has($action[2]))
            ->take(8)
            ->map(fn (array $action) => ['key' => $action[0], 'label' => __($action[1]), 'url' => route($action[2]), 'icon' => $action[5]])
            ->values()->all();
    }

    /**
     * Sections the user may mark that have active students but no attendance saved for today.
     *
     * @return Collection<int, array{label: string, students: int, url: string}>|null
     */
    private function registersToTake(User $user): ?Collection
    {
        if (array_key_exists($user->id, $this->registers)) {
            return $this->registers[$user->id];
        }

        return $this->registers[$user->id] = (function () use ($user) {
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
        })();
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

        $terms = $this->openTerms($year->id);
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

    /** Exam terms of the current year that have started, are not published and still miss marks (cached 10 minutes). */
    private function termsWithMissingMarks(): int
    {
        $year = $this->roster->currentYear();
        if (! $year) {
            return 0;
        }

        return Cache::remember(school_cache_key('dashboard:terms-missing-marks:'.today()->toDateString()), 600,
            fn () => $this->openTerms($year->id)->filter(fn (ExamTerm $term) => $this->missingMarks->forTerm($term)['marks'] !== [])->count());
    }

    /** @return Collection<int, ExamTerm> started, unpublished terms of the year */
    private function openTerms(int $yearId): Collection
    {
        return ExamTerm::where('academic_year_id', $yearId)->whereNull('published_at')
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', today()->toDateString()))
            ->ordered()->get();
    }

    /** @return Collection<int, TimetableSlot> the teacher's periods today (none on Saturday) */
    private function periodsToday(User $user): Collection
    {
        $year = $this->roster->currentYear();
        $staffId = $this->staffId($user);
        $day = today()->dayOfWeek + 1; // TimetableSlot: 1 = Sunday … 6 = Friday
        if (! $year || ! $staffId || ! array_key_exists($day, TimetableSlot::DAYS)) {
            return collect();
        }

        return TimetableSlot::where('staff_id', $staffId)->where('academic_year_id', $year->id)->where('day_of_week', $day)
            ->with(['subject', 'section.schoolClass'])->orderBy('period_number')->get();
    }

    /** The period going on now, else the next one today; null once the day's periods are over. */
    private function currentPeriodId(Collection $periods): ?int
    {
        $now = now()->format('H:i');

        return $periods->first(fn (TimetableSlot $slot) => substr((string) $slot->ends_at, 0, 5) > $now)?->id;
    }

    /** @return Collection<int, Homework> the teacher's open homework due from today to a few days ahead */
    private function homeworkDueSoon(User $user): Collection
    {
        $staffId = $this->staffId($user);
        if (! $staffId) {
            return collect();
        }

        return Homework::forTeacher($staffId)->where('status', 'assigned')
            ->whereBetween('due_on', [today()->toDateString(), today()->addDays(self::HOMEWORK_DAYS_AHEAD)->toDateString().' 23:59:59'])
            ->with(['section.schoolClass', 'subject'])->orderBy('due_on')->limit(6)->get();
    }

    /** Parent messages not yet read by staff: the teacher's own conversations; for admins, the whole school's. */
    private function unreadMessages(User $user): int
    {
        return (int) Conversation::when(! $user->isSchoolAdmin(), fn ($q) => $q->where('user_id', $user->id))->sum('staff_unread');
    }

    /**
     * The students who owe the most, with their class.
     *
     * @return Collection<int, array{student: Student, due: int, class: ?string, url: string}>
     */
    private function topDues(int $limit = 5): Collection
    {
        $rows = FeeInvoice::outstanding()->toBase()->selectRaw('student_id, SUM(amount + fine - paid) as due')
            ->groupBy('student_id')->havingRaw('SUM(amount + fine - paid) > 0')->orderByDesc('due')->limit($limit)->get();
        $students = Student::with('currentEnrollment.section.schoolClass')->whereIn('id', $rows->pluck('student_id'))->get()->keyBy('id');

        return $rows->map(fn ($row) => ($student = $students->get($row->student_id)) ? [
            'student' => $student,
            'due' => (int) $row->due,
            'class' => $student->currentEnrollment?->section?->label(),
            'url' => route('admin.fees.collect', $student),
        ] : null)->filter()->values();
    }

    private function staffId(User $user): ?int
    {
        return $this->staffIds[$user->id] ??= StaffMember::where('user_id', $user->id)->value('id');
    }

    /** @return array{key: string, label: string, count: int, url: string, icon: string} */
    private function item(string $key, string $label, int $count, string $url, string $icon): array
    {
        return ['key' => $key, 'label' => $label, 'count' => $count, 'url' => $url, 'icon' => $icon];
    }
}
