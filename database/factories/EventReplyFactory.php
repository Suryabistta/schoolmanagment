<?php

namespace Database\Factories;

use App\Enums\RsvpResponse;
use App\Models\EventReply;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Events and guardians have no factories: pass event_id and guardian_id.
 *
 * @extends Factory<EventReply>
 */
class EventReplyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'response' => RsvpResponse::Going,
            'attending' => fake()->numberBetween(1, 4),
        ];
    }

    public function notGoing(): static
    {
        return $this->state(fn () => ['response' => RsvpResponse::NotGoing, 'attending' => null]);
    }

    public function maybe(): static
    {
        return $this->state(fn () => ['response' => RsvpResponse::Maybe]);
    }
}
