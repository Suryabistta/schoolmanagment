<?php

namespace App\Services\Meetings;

use App\Models\Guardian;
use App\Models\ParentMeeting;
use App\Models\ParentMeetingBooking;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ModuleManager;
use App\Services\Push\PushService;
use App\Support\NepaliDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Parent–teacher meetings: a teacher (or an admin for a teacher) opens a meeting day for some
 * sections; parents of those sections book one slot per child and may cancel until
 * ParentMeeting::CANCEL_CUTOFF_HOURS before it. The unique keys on parent_meeting_bookings are what
 * stops two families taking one slot, even when they tap at the same moment.
 */
class MeetingService
{
    public function __construct(private AuditLogger $audit, private PushService $push, private ModuleManager $modules) {}

    /**
     * Opens a meeting day and tells each section's parents (push, as a class announcement).
     *
     * @param  array{title?: ?string, date: string, start: string, end: string, slot_minutes: int, location?: ?string}  $data
     * @param  Collection<int, Section>  $sections  with schoolClass loaded
     */
    public function create(User $by, User $teacher, array $data, Collection $sections): ParentMeeting
    {
        $startsAt = Carbon::parse($data['date'].' '.$data['start']);
        $endsAt = Carbon::parse($data['date'].' '.$data['end']);
        if (! $startsAt->isFuture()) {
            throw ValidationException::withMessages(['start' => 'The meeting must start later than now.']);
        }
        $clash = ParentMeeting::where('teacher_id', $teacher->id)
            ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)
            ->exists();
        if ($clash) {
            throw ValidationException::withMessages(['start' => "{$teacher->name} already has a meeting at that time."]);
        }

        $meeting = DB::transaction(function () use ($by, $teacher, $data, $sections, $startsAt, $endsAt) {
            $meeting = ParentMeeting::create([
                'teacher_id' => $teacher->id,
                'created_by' => $by->id,
                'title' => filled($data['title'] ?? null) ? trim($data['title']) : null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'slot_minutes' => $data['slot_minutes'],
                'location' => filled($data['location'] ?? null) ? trim($data['location']) : null,
            ]);
            $meeting->sections()->attach($sections->mapWithKeys(fn (Section $s) => [$s->id => ['school_id' => $meeting->school_id]])->all());

            return $meeting;
        });

        $this->audit->log('parent_meeting.created', $meeting, [
            'teacher_id' => $teacher->id,
            'sections' => $sections->pluck('id')->all(),
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
        ]);
        $this->announce($meeting, $by, $teacher, $sections);

        return $meeting;
    }

    /**
     * Books [time] ("10:20") at [meeting] for [student], a child of [guardian] (checked by the caller).
     */
    public function book(Guardian $guardian, ParentMeeting $meeting, Student $student, string $time): ParentMeetingBooking
    {
        $sectionId = $student->currentEnrollment?->section_id;
        abort_unless($sectionId && $meeting->sections()->whereKey($sectionId)->exists(), 403, "This meeting is not for {$student->first_name}'s class.");
        if ($meeting->isOver()) {
            throw ValidationException::withMessages(['slot' => 'This meeting is over.']);
        }
        $slot = collect($meeting->slots())->first(fn (Carbon $at) => $at->format('H:i') === $time)
            ?? throw ValidationException::withMessages(['slot' => 'Choose one of the meeting\'s times.']);
        if (! $slot->isFuture()) {
            throw ValidationException::withMessages(['slot' => 'That time has passed. Choose a later one.']);
        }

        try {
            return DB::transaction(function () use ($guardian, $meeting, $student, $slot) {
                // Bookings for one meeting queue up here; the unique keys decide who got the slot.
                ParentMeeting::whereKey($meeting->id)->lockForUpdate()->firstOrFail();

                return ParentMeetingBooking::create([
                    'parent_meeting_id' => $meeting->id,
                    'student_id' => $student->id,
                    'guardian_id' => $guardian->id,
                    'slot_at' => $slot,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $childBooked = ParentMeetingBooking::where('parent_meeting_id', $meeting->id)->where('student_id', $student->id)->exists();

            throw ValidationException::withMessages(['slot' => $childBooked
                ? "{$student->first_name} already has a time at this meeting. Cancel it first to choose another."
                : 'Someone has just booked that time. Please choose another.']);
        }
    }

    /** Frees the slot again; refused within the cut-off (the teacher has planned the day by then). */
    public function cancel(ParentMeetingBooking $booking): void
    {
        if (! $booking->canBeCancelled()) {
            throw ValidationException::withMessages(['booking' => 'Bookings can be cancelled until '.ParentMeeting::CANCEL_CUTOFF_HOURS.' hours before the time. Please message the teacher instead.']);
        }
        $booking->delete();
    }

    /** @param  Collection<int, Section>  $sections */
    private function announce(ParentMeeting $meeting, User $by, User $teacher, Collection $sections): void
    {
        if (! $this->modules->enabled('meetings') || ! $this->modules->enabled('push')) {
            return;
        }
        $when = NepaliDate::bs($meeting->starts_at, 'j F Y').' BS, '.$meeting->starts_at->format('H:i').'–'.$meeting->ends_at->format('H:i');
        foreach ($sections as $section) {
            $this->push->queueAnnouncement(
                Str::limit($meeting->title ?: 'Parent–teacher meeting', 100, ''),
                Str::limit("{$teacher->name} meets the parents of {$section->label()} on {$when}. Book a time in the app.", 255),
                $by,
                section: $section,
            );
        }
    }
}
