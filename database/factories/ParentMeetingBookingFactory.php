<?php

namespace Database\Factories;

use App\Models\ParentMeeting;
use App\Models\ParentMeetingBooking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The meeting's first slot. Students and guardians have no factories: pass student_id and guardian_id.
 *
 * @extends Factory<ParentMeetingBooking>
 */
class ParentMeetingBookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_meeting_id' => ParentMeeting::factory(),
            'slot_at' => fn (array $attributes) => ParentMeeting::findOrFail($attributes['parent_meeting_id'])->starts_at,
        ];
    }
}
