<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Conversation;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\EventReply;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\HostelRoom;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentOutpass;
use App\Models\TimetableSlot;
use App\Models\TransportRoute;
use App\Models\User;
use App\Services\Attendance\AttendanceService;
use App\Services\Exams\ExamRoutine;
use App\Services\Fees\Money;
use App\Services\Messaging\ConversationService;
use App\Services\Mobile\PortalAccess;
use App\Services\ModuleManager;
use App\Support\NepaliDate;
use App\Support\SchoolWeek;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Signed-in mobile portal (auth:sanctum on the school host): who the user is, today's overview,
 * the school calendar and the notices meant for them. Access rules: App\Services\Mobile\PortalAccess.
 */
class PortalController extends ApiController
{
    public function __construct(private PortalAccess $access) {}

    public function me(Request $request): JsonResponse
    {
        $account = $request->user();
        $role = $this->access->role($request);

        return response()->json(['data' => [
            'name' => $account instanceof Student ? $account->fullName() : $account->name,
            'role' => $role,
            'school' => ['name' => app(CurrentSchool::class)->getOrFail()->name],
            'features' => $this->access->features(),
            'weekly_off_days' => SchoolWeek::offDays(),
            'children' => PortalAccess::isFamily($role) ? $this->access->children($account) : [],
        ]]);
    }

    public function overview(Request $request, ModuleManager $modules): JsonResponse
    {
        $account = $request->user();
        $role = $this->access->role($request);
        $year = AcademicYear::current()->first();
        $day = today()->dayOfWeek + 1; // timetable: 1 = Sunday … 7 = Saturday

        $data = [
            'role' => $role,
            'features' => $this->access->features(),
            'academic_year' => $year?->name ?? '',
            'today' => [
                'date_ad' => today()->toDateString(),
                'date_bs' => NepaliDate::bs(today(), 'Y-m-d'),
                'day_name' => today()->format('l'),
                'is_day_off' => SchoolWeek::isOff(today()),
                'is_saturday' => SchoolWeek::isOff(today()), // older app builds
            ],
            // Staff phones subscribe to this for new messages.
            'staff_push_topic' => $account instanceof User && $modules->enabled('push') ? ConversationService::userTopic($account) : null,
            // Parents: their own private topic (teacher messages reach only them, not the whole family).
            'guardian_push_topic' => $account instanceof Guardian && $modules->enabled('push') ? ConversationService::guardianTopic($account) : null,
            // Parent ↔ teacher messages (badge); 0 when the school does not use them (chat module).
            'unread_messages' => match (true) {
                ! $modules->enabled('chat') => 0,
                $account instanceof Guardian => (int) Conversation::where('guardian_id', $account->id)->sum('guardian_unread'),
                $account instanceof User => (int) Conversation::where('user_id', $account->id)->sum('staff_unread'),
                default => 0,
            },
            // Staff: whether the app offers "Send SMS" (messaging module and send-sms: admins, class teachers).
            'can_send_sms' => $account instanceof User && $modules->enabled('messaging') && $account->can('send-sms'),
            'stats' => [],
            'recent_homework' => [],
            'today_routine' => [],
            'next_exam' => null,
            'today_attendance' => null,
            'attendance_month' => null,
            'fees_due' => null,
        ];

        if (PortalAccess::isFamily($role)) {
            $student = $this->access->child($request);
            $enrollment = $student?->currentEnrollment;
            $data['children'] = $this->access->children($account);
            $data['student'] = $student ? $this->access->childJson($student) : null;
            if ($enrollment && $year) {
                $scope = fn (Builder $q) => $q->where('academic_year_id', $year->id)->where('section_id', $enrollment->section_id);
                $data['today_routine'] = $modules->enabled('timetable') ? $this->routine(TimetableSlot::query()->tap($scope), $day) : [];
                $data['recent_homework'] = $modules->enabled('homework') ? $this->homework(Homework::query()->tap($scope)) : [];
                $data['next_exam'] = $modules->enabled('exams') ? app(ExamRoutine::class)->next($enrollment) : null;
                // For the home-screen widget: today's mark (null = not marked yet) and what's owed.
                $data['today_attendance'] = $modules->enabled('attendance')
                    ? StudentAttendance::where('enrollment_id', $enrollment->id)->whereDate('date', today())->first()?->status->value
                    : null;
                $data['attendance_month'] = $modules->enabled('attendance') ? $this->attendanceThisMonth($enrollment) : null;
                if ($modules->enabled('fees')) {
                    $owed = FeeInvoice::outstanding()->where('student_id', $student->id)->get();
                    $due = (int) $owed->sum(fn (FeeInvoice $i) => $i->balance());
                    $data['fees_due'] = $due > 0 ? [
                        'amount' => Money::format($due),
                        'overdue' => $owed->contains(fn (FeeInvoice $i) => $i->due_on?->lt(today())),
                    ] : null;
                }
            }
        } elseif ($role === 'teacher') {
            $staff = StaffMember::where('user_id', $account->id)->first();
            if ($staff && $year) {
                $scope = fn (Builder $q) => $q->where('academic_year_id', $year->id)->where('staff_id', $staff->id);
                $data['today_routine'] = $modules->enabled('timetable') ? $this->routine(TimetableSlot::query()->tap($scope), $day) : [];
                $data['recent_homework'] = $modules->enabled('homework') ? $this->homework(Homework::query()->tap($scope), withSubmissions: true) : [];
                $data['stats'] = ['homework_assigned' => $modules->enabled('homework') ? Homework::query()->tap($scope)->whereDate('assigned_on', today())->count() : 0];
            }
        } elseif ($role !== 'editor') { // content editors get no school figures
            $data['stats'] = array_filter([
                'total_students' => Student::active()->count(),
                'total_teachers' => StaffMember::where('status', 'active')->count(),
                'total_classes' => SchoolClass::count(),
                // Optional modules: only counted when the school uses them.
                'total_bus_routes' => $modules->enabled('transport') ? TransportRoute::count() : null,
                'total_hostel_rooms' => $modules->enabled('hostel') ? HostelRoom::count() : null,
                'pending_outpasses' => $modules->enabled('outpass') ? StudentOutpass::where('status', 'pending')->count() : null,
                'homework_assigned' => $modules->enabled('homework') ? Homework::whereDate('assigned_on', today())->count() : null,
            ], fn ($v) => $v !== null);
        }

        return response()->json(['data' => $data]);
    }

    /**
     * A child's attendance so far in the current BS month, for the parent's home screen.
     *
     * @return array{month: string, days: int, present: int, absent: int, late: int, leave: int, percent: ?float}|null
     */
    private function attendanceThisMonth(Enrollment $enrollment): ?array
    {
        $calendar = app(AttendanceService::class);
        [$year, $month] = $calendar->currentBsMonth();
        $range = $calendar->bsMonthRange($year, $month);
        if ($range === null) {
            return null;
        }

        $counts = StudentAttendance::where('enrollment_id', $enrollment->id)
            ->whereBetween('date', [$range[0]->toDateString(), min($range[1], today())->toDateString().' 23:59:59'])
            ->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $count = fn (AttendanceStatus $status) => (int) ($counts[$status->value] ?? 0);
        $days = (int) $counts->sum();

        return [
            'month' => AttendanceService::BS_MONTHS[$month],
            'days' => $days,
            'present' => $count(AttendanceStatus::Present),
            'absent' => $count(AttendanceStatus::Absent),
            'late' => $count(AttendanceStatus::Late),
            'leave' => $count(AttendanceStatus::Leave),
            'percent' => $days > 0 ? round(($count(AttendanceStatus::Present) + $count(AttendanceStatus::Late)) / $days * 100, 1) : null,
        ];
    }

    /**
     * School calendar for one BS month (?month=2083-08, default this month): weekly days off,
     * holidays and published events, each with AD and BS dates.
     */
    public function calendar(Request $request, AttendanceService $attendance, ModuleManager $modules): JsonResponse
    {
        $this->access->role($request);
        [$bsYear, $bsMonth] = self::bsMonth($request, $attendance);
        $range = $attendance->bsMonthRange($bsYear, $bsMonth);
        abort_if($range === null, 422, 'That month is outside the supported calendar.');
        [$from, $to] = $range;

        $holidays = collect($attendance->holidaysBetween($from, $to))
            ->sortKeys()
            ->map(function (string $title, string $date) {
                $day = Carbon::parse($date);

                return [
                    'date' => $date,
                    'date_bs' => NepaliDate::bs($day, 'Y-m-d'),
                    'title' => $title,
                    'type' => SchoolWeek::isOff($day) && $title === SchoolWeek::offDayName($day) ? 'weekly_off' : 'holiday',
                ];
            })->values();

        // Parents: their reply to each event (going | maybe | not_going), see PortalEventController.
        $myReplies = $request->user() instanceof Guardian && $modules->enabled('events')
            ? EventReply::where('guardian_id', $request->user()->id)->toBase()->pluck('response', 'event_id')
            : collect();
        $events = $modules->enabled('events')
            ? Event::published()
                ->where('starts_at', '<', $to->copy()->addDay())
                ->where(fn ($q) => $q->where('starts_at', '>=', $from)->orWhere('ends_at', '>=', $from))
                ->orderBy('starts_at')->limit(100)->get()
                ->map(fn (Event $e) => [
                    'slug' => $e->slug,
                    'title' => $e->title,
                    'starts_at' => $e->starts_at->toIso8601String(),
                    'ends_at' => $e->ends_at?->toIso8601String(),
                    'date_bs' => NepaliDate::bs($e->starts_at, 'Y-m-d'),
                    'location' => $e->location,
                    'is_cancelled' => (bool) $e->is_cancelled,
                    'my_reply' => $myReplies[$e->id] ?? null,
                ])->values()
            : [];

        return response()->json(['data' => [
            'month' => ['year' => $bsYear, 'month' => $bsMonth, 'name' => AttendanceService::BS_MONTHS[$bsMonth], 'from' => $from->toDateString(), 'to' => $to->toDateString()],
            'weekly_off_days' => SchoolWeek::offDays(),
            'holidays' => $holidays,
            'events' => $events,
        ]]);
    }

    /** Notices for the signed-in user: everyone's, plus the classes/sections they may see. */
    public function notices(Request $request): JsonResponse
    {
        $role = $this->access->role($request);
        $this->access->requireModule('notices');

        $query = Notice::query()->with(['category', 'schoolClass', 'section'])->current();
        if (PortalAccess::isFamily($role)) {
            $query->visibleToEnrollment($this->access->child($request)?->currentEnrollment);
        } else {
            // null = all: admins, and content editors (they manage every notice on the website)
            $sections = $role === 'editor' ? null : $this->access->sectionIds($request);
            $query->publishedToAnyAudience()->where(function (Builder $q) use ($sections) {
                $q->where(fn ($q) => $q->whereNull('school_class_id')->whereNull('section_id'));
                if ($sections === null) {
                    $q->orWhereNotNull('school_class_id');
                } elseif ($sections !== []) {
                    $q->orWhereIn('section_id', $sections)
                        ->orWhere(fn ($q) => $q->whereNull('section_id')
                            ->whereIn('school_class_id', Section::whereIn('id', $sections)->select('school_class_id')));
                }
            });
        }

        $notices = $query->orderByDesc('is_pinned')->orderByDesc('published_at')->limit(30)->get();

        return response()->json(['data' => $notices->map(fn (Notice $n) => [
            'slug' => $n->slug,
            'title' => $n->title,
            'is_pinned' => (bool) $n->is_pinned,
            'category' => $n->category?->name,
            'audience' => $n->section ? trim(($n->schoolClass?->name ?? '').' – '.$n->section->name) : $n->schoolClass?->name,
            'published_at' => $n->published_at?->toIso8601String(),
            'published_bs' => $n->published_at ? NepaliDate::bs($n->published_at, 'Y-m-d') : null,
            'content_html' => $n->description,
            'attachment_url' => $n->attachmentUrl(),
        ])->values()]);
    }

    /** @return array{0: int, 1: int} BS [year, month] from ?month=YYYY-MM, default the current month */
    public static function bsMonth(Request $request, AttendanceService $attendance): array
    {
        if (preg_match('/^(\d{4})-(\d{1,2})$/', (string) $request->query('month'), $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            return [(int) $m[1], (int) $m[2]];
        }

        return $attendance->currentBsMonth();
    }

    /** @return list<array<string, mixed>> */
    private function routine(Builder $slots, int $day): array
    {
        return $slots->with(['schoolClass', 'section', 'subject', 'teacher'])
            ->where('day_of_week', $day)
            ->where('type', 'class')
            ->orderBy('period_number')
            ->get()
            ->map(fn (TimetableSlot $s) => [
                'period' => $s->period_number,
                'class' => $s->schoolClass?->name,
                'section' => $s->section?->name,
                'subject' => $s->subject?->name,
                'teacher' => $s->teacher?->name,
                'room_no' => $s->room_no,
                'starts_at' => substr((string) $s->starts_at, 0, 5),
                'ends_at' => substr((string) $s->ends_at, 0, 5),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  bool  $withSubmissions  teachers: how many photo submissions each has, so the app still offers
     *                                 "Submissions" for photos already sent once the school switches them off
     * @return list<array<string, mixed>>
     */
    private function homework(Builder $homework, bool $withSubmissions = false): array
    {
        return $homework->with(['schoolClass', 'section', 'subject', 'teacher'])
            ->when($withSubmissions, fn (Builder $query) => $query->withCount('submissions'))
            ->latest('assigned_on')
            ->limit(15)
            ->get()
            ->map(fn (Homework $h) => [
                'id' => $h->id,
                'class' => $h->schoolClass?->name,
                'section' => $h->section?->name,
                'subject' => $h->subject?->name,
                'teacher' => $h->teacher?->name,
                'title' => $h->title,
                'description' => $h->description,
                'due_on' => $h->due_on->toDateString(),
                'due_on_bs' => $h->due_on_bs ?? NepaliDate::bs($h->due_on, 'Y-m-d'),
                'status' => $h->status,
                ...($withSubmissions ? ['submissions' => (int) $h->submissions_count] : []),
            ])
            ->values()
            ->all();
    }
}
