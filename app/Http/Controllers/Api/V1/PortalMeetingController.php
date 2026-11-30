<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Models\Guardian;
use App\Models\ParentMeeting;
use App\Models\ParentMeetingBooking;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\Meetings\MeetingService;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Parent–teacher meetings in the app. Teachers open meeting days for their own sections (admins for any
 * teacher and section); parents of those sections book one slot per child and cancel until the cut-off.
 * Teachers see who booked (student and parent name); parents' phone numbers only for those who may see
 * them on the web ("view-student-details": school admins). Rules: App\Services\Meetings\MeetingService.
 */
class PortalMeetingController extends ApiController
{
    /** Staff keep seeing a meeting this many days after it ended. */
    private const RECENT_DAYS = 14;

    /** Slot lengths the app offers (minutes). */
    private const SLOT_LENGTHS = [5, 10, 15, 20, 30];

    public function __construct(private PortalAccess $access, private MeetingService $meetings, private Roster $roster) {}

    /** Parents: upcoming meetings for their children's sections. Teachers: their own. Admins: all. */
    public function index(Request $request): JsonResponse
    {
        $role = $this->access->role($request);
        if ($role === 'guardian') {
            return $this->forGuardian($request->user());
        }
        $user = $this->access->staff($request, ['admin', 'teacher']);

        $meetings = ParentMeeting::with(['teacher', 'sections.schoolClass'])->withCount('bookings')
            ->when($role === 'teacher', fn ($q) => $q->where('teacher_id', $user->id))
            ->where('ends_at', '>=', now()->subDays(self::RECENT_DAYS))
            ->orderBy('starts_at')->limit(100)->get()
            // Coming up first (soonest on top), then the ones already over (latest first).
            ->sortBy(fn (ParentMeeting $m) => $m->isOver() ? PHP_INT_MAX - $m->starts_at->timestamp : $m->starts_at->timestamp);

        return response()->json(['data' => [
            'meetings' => $meetings->map(fn (ParentMeeting $m) => [...$this->summary($m), 'booked' => $m->bookings_count])->values(),
            'cancel_hours' => ParentMeeting::CANCEL_CUTOFF_HOURS,
        ]]);
    }

    /** For the new-meeting form: sections it can be for, and (admins) who can host it. */
    public function options(Request $request): JsonResponse
    {
        $user = $this->access->staff($request, ['admin', 'teacher']);
        $admin = $this->access->role($request) === 'admin';

        return response()->json(['data' => [
            'sections' => $this->roster->sectionsFor($user)->map(fn (Section $s) => ['id' => $s->id, 'name' => $s->label()])->values(),
            'teachers' => $admin
                ? User::whereIn('role', [Role::Teacher, Role::SchoolAdmin])->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                    ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])->values()
                : [],
            'slot_minutes' => self::SLOT_LENGTHS,
            'cancel_hours' => ParentMeeting::CANCEL_CUTOFF_HOURS,
        ]]);
    }

    /**
     * Open a meeting day: {date (Y-m-d), start, end (H:i), slot_minutes, sections: [ids], location?, title?};
     * admins also {teacher}. Parents of the sections are notified.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $this->access->staff($request, ['admin', 'teacher']);
        $admin = $this->access->role($request) === 'admin';
        $data = $request->validate([
            'teacher' => [Rule::requiredIf($admin), 'nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'slot_minutes' => ['required', 'integer', 'min:5', 'max:60'],
            'location' => ['nullable', 'string', 'max:255'],
            'sections' => ['required', 'array', 'min:1', 'max:30'],
            'sections.*' => ['integer', 'distinct'],
        ]);

        $minutes = Carbon::parse($data['start'])->diffInMinutes(Carbon::parse($data['end']));
        $slots = intdiv((int) $minutes, (int) $data['slot_minutes']);
        if ($slots < 1 || $slots > ParentMeeting::MAX_SLOTS) {
            throw ValidationException::withMessages(['end' => $slots < 1
                ? 'The meeting is shorter than one slot.'
                : 'That is more than '.ParentMeeting::MAX_SLOTS.' slots. Use longer slots or a shorter day.']);
        }

        $teacher = $admin
            ? User::whereIn('role', [Role::Teacher, Role::SchoolAdmin])->where('is_active', true)->find($data['teacher'])
                ?? throw ValidationException::withMessages(['teacher' => 'Choose a teacher from the list.'])
            : $user;
        $sections = Section::with('schoolClass')->whereIn('id', $data['sections'])->get();
        if ($sections->count() !== count($data['sections'])) {
            throw ValidationException::withMessages(['sections' => 'Choose sections from the list.']);
        }
        foreach ($sections as $section) {
            abort_unless($this->roster->canAccessSection($user, $section), 403, 'You can only open meetings for your own classes.');
        }

        $meeting = $this->meetings->create($user, $teacher, $data, $sections);
        $meeting->load(['teacher', 'sections.schoolClass']);

        return response()->json(['data' => [...$this->summary($meeting), 'booked' => 0]], 201);
    }

    /** Parents: the free times and their children's bookings. Teacher (own meeting) and admins: the schedule. */
    public function show(Request $request, ParentMeeting $meeting): JsonResponse
    {
        $role = $this->access->role($request);
        $meeting->load(['teacher', 'sections.schoolClass']);

        if ($role === 'guardian') {
            $children = $this->childrenIn($request->user(), $meeting);
            abort_if($children->isEmpty(), 403, 'This meeting is not for your children\'s classes.');
            $bookings = $meeting->bookings()->get();
            $mine = $bookings->whereIn('student_id', $children->pluck('id'));

            return response()->json(['data' => [
                ...$this->summary($meeting),
                ...$this->guardianView($meeting, $children, $bookings),
                'slots' => collect($meeting->slots())->map(function (Carbon $at) use ($meeting, $bookings, $mine) {
                    $taken = $bookings->first(fn (ParentMeetingBooking $b) => $b->slot_at->eq($at));

                    return [
                        'time' => $at->format('H:i'),
                        'ends' => $at->copy()->addMinutes($meeting->slot_minutes)->format('H:i'),
                        'free' => $taken === null && $at->isFuture(),
                        'past' => ! $at->isFuture(),
                        // One of this parent's children has it (never says who else booked).
                        'mine' => $taken !== null && $mine->contains('id', $taken->id) ? $taken->student_id : null,
                    ];
                })->values(),
            ]]);
        }

        $user = $this->access->staff($request, ['admin', 'teacher']);
        abort_unless($role === 'admin' || $meeting->teacher_id === $user->id, 403, 'You can only see your own meetings.');
        $phones = $user->can('view-student-details');
        $bookings = $meeting->bookings()->with(['student.currentEnrollment.section.schoolClass', 'guardian'])->get();

        return response()->json(['data' => [
            ...$this->summary($meeting),
            'booked' => $bookings->count(),
            'slots' => collect($meeting->slots())->map(function (Carbon $at) use ($meeting, $bookings, $phones) {
                $booking = $bookings->first(fn (ParentMeetingBooking $b) => $b->slot_at->eq($at));

                return [
                    'time' => $at->format('H:i'),
                    'ends' => $at->copy()->addMinutes($meeting->slot_minutes)->format('H:i'),
                    'booking' => $booking === null ? null : [
                        'id' => $booking->id,
                        'student' => $booking->student?->fullName(),
                        'class' => $booking->student?->currentEnrollment?->section?->label(),
                        'roll_no' => $booking->student?->currentEnrollment?->roll_no,
                        'guardian' => $booking->guardian?->name,
                        'phone' => $phones ? $booking->guardian?->phone : null,
                    ],
                ];
            })->values(),
        ]]);
    }

    /** Parents: book {student, slot: "H:i"}. One slot per child per meeting; a taken slot is a 422. */
    public function book(Request $request, ParentMeeting $meeting): JsonResponse
    {
        abort_unless($this->access->role($request) === 'guardian', 403, 'Only parents book meeting times.');
        $data = $request->validate(['student' => ['required', 'integer'], 'slot' => ['required', 'date_format:H:i']]);
        $student = $this->access->child($request);

        $booking = $this->meetings->book($request->user(), $meeting, $student, $data['slot']);

        return response()->json(['data' => $this->booking($booking, $meeting)], 201);
    }

    /** Parents: cancel a child's booking, until ParentMeeting::CANCEL_CUTOFF_HOURS before it. */
    public function cancel(Request $request, ParentMeetingBooking $booking): JsonResponse
    {
        abort_unless($this->access->role($request) === 'guardian', 403, 'Only parents cancel meeting bookings.');
        abort_unless($request->user()->students()->whereKey($booking->student_id)->exists(), 403, 'You can only cancel your own children\'s bookings.');

        $this->meetings->cancel($booking);

        return response()->json(['data' => ['cancelled' => true]]);
    }

    private function forGuardian(Guardian $guardian): JsonResponse
    {
        $children = $this->activeChildren($guardian);
        $meetings = ParentMeeting::upcoming()->with(['teacher', 'sections.schoolClass'])
            ->whereHas('sections', fn ($q) => $q->whereIn('sections.id', $children->pluck('currentEnrollment.section_id')->unique()->values()))
            ->orderBy('starts_at')->limit(50)->get();
        $bookings = ParentMeetingBooking::whereIn('parent_meeting_id', $meetings->pluck('id'))->get()->groupBy('parent_meeting_id');

        return response()->json(['data' => [
            'meetings' => $meetings->map(fn (ParentMeeting $m) => [
                ...$this->summary($m),
                ...$this->guardianView($m, $this->inMeeting($children, $m), $bookings->get($m->id, collect())),
            ])->values(),
            'cancel_hours' => ParentMeeting::CANCEL_CUTOFF_HOURS,
        ]]);
    }

    /**
     * Free future slots, and each of the parent's children at this meeting with their booking.
     *
     * @param  Collection<int, Student>  $children
     * @param  Collection<int, ParentMeetingBooking>  $bookings  every booking of the meeting
     * @return array{free_slots: int, children: list<array{student_id: int, name: string, booking: ?array{id: int, time: string, ends: string, can_cancel: bool}}>}
     */
    private function guardianView(ParentMeeting $meeting, Collection $children, Collection $bookings): array
    {
        $taken = $bookings->map(fn (ParentMeetingBooking $b) => $b->slot_at->format('H:i'))->all();

        return [
            'free_slots' => collect($meeting->slots())->filter(fn (Carbon $at) => $at->isFuture() && ! in_array($at->format('H:i'), $taken, true))->count(),
            'children' => $children->map(function (Student $s) use ($meeting, $bookings) {
                $booking = $bookings->firstWhere('student_id', $s->id);

                return ['student_id' => $s->id, 'name' => $s->fullName(), 'booking' => $booking ? $this->booking($booking, $meeting) : null];
            })->values()->all(),
        ];
    }

    /** @return Collection<int, Student> the parent's active children with a section this year */
    private function activeChildren(Guardian $guardian): Collection
    {
        return $guardian->students()->active()->with('currentEnrollment')->orderBy('first_name')->get()
            ->filter(fn (Student $s) => $s->currentEnrollment?->section_id !== null)->values();
    }

    /**
     * @param  Collection<int, Student>  $children
     * @return Collection<int, Student>
     */
    private function inMeeting(Collection $children, ParentMeeting $meeting): Collection
    {
        return $children->filter(fn (Student $s) => $meeting->sections->contains('id', $s->currentEnrollment->section_id))->values();
    }

    /** @return Collection<int, Student> */
    private function childrenIn(Guardian $guardian, ParentMeeting $meeting): Collection
    {
        return $this->inMeeting($this->activeChildren($guardian), $meeting);
    }

    /** @return array{id: int, time: string, ends: string, can_cancel: bool} */
    private function booking(ParentMeetingBooking $booking, ParentMeeting $meeting): array
    {
        return [
            'id' => $booking->id,
            'time' => $booking->slot_at->format('H:i'),
            'ends' => $booking->slot_at->copy()->addMinutes($meeting->slot_minutes)->format('H:i'),
            'can_cancel' => $booking->canBeCancelled(),
        ];
    }

    /**
     * @return array{id: int, title: string, teacher: ?string, date: string, date_bs: ?string, day: string, starts_at: string, ends_at: string, slot_minutes: int, location: ?string, sections: list<string>, total_slots: int, is_over: bool}
     */
    private function summary(ParentMeeting $meeting): array
    {
        return [
            'id' => $meeting->id,
            'title' => $meeting->displayTitle(),
            'teacher' => $meeting->teacher?->name,
            'date' => $meeting->starts_at->toDateString(),
            'date_bs' => NepaliDate::bs($meeting->starts_at, 'Y-m-d'),
            'day' => $meeting->starts_at->format('l'),
            'starts_at' => $meeting->starts_at->format('H:i'),
            'ends_at' => $meeting->ends_at->format('H:i'),
            'slot_minutes' => $meeting->slot_minutes,
            'location' => $meeting->location,
            'sections' => $meeting->sections->map(fn (Section $s) => $s->label())->values()->all(),
            'total_slots' => count($meeting->slots()),
            'is_over' => $meeting->isOver(),
        ];
    }
}
