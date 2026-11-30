<?php

namespace Database\Factories;

use App\Models\PermissionSlip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A slip for everyone, due in a week, that needs an answer.
 *
 * @extends Factory<PermissionSlip>
 */
class PermissionSlipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Picnic to Godawari', 'Science museum visit', 'Photos on the school website']),
            'details' => 'Bus leaves at 8:00 and returns by 16:00. Bring lunch and water.',
            'due_on' => today()->addWeek(),
            'requires_response' => true,
        ];
    }

    /** Due date has passed: parents can no longer answer. */
    public function closed(): static
    {
        return $this->state(fn () => ['due_on' => today()->subDay()]);
    }
}
