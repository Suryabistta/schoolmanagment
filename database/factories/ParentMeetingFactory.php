<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\ParentMeeting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A morning meeting the day after tomorrow, 10:00–12:00 in 10-minute slots, with a new teacher.
 * Attach sections with ->hasAttached() or $meeting->sections()->attach($ids, ['school_id' => …]).
 *
 * @extends Factory<ParentMeeting>
 */
class ParentMeetingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $day = today()->addDays(2);

        return [
            'teacher_id' => User::factory()->state(['role' => Role::Teacher]),
            'title' => null,
            'starts_at' => $day->copy()->setTime(10, 0),
            'ends_at' => $day->copy()->setTime(12, 0),
            'slot_minutes' => 10,
            'location' => fake()->randomElement(['Room 5', 'Library', 'Assembly hall']),
        ];
    }

    /** Already over (yesterday). */
    public function past(): static
    {
        return $this->state(fn () => [
            'starts_at' => today()->subDay()->setTime(10, 0),
            'ends_at' => today()->subDay()->setTime(12, 0),
        ]);
    }
}
