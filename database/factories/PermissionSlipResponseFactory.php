<?php

namespace Database\Factories;

use App\Enums\SlipDecision;
use App\Models\PermissionSlip;
use App\Models\PermissionSlipResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Students and guardians have no factories: pass student_id (and guardian_id).
 *
 * @extends Factory<PermissionSlipResponse>
 */
class PermissionSlipResponseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'permission_slip_id' => PermissionSlip::factory(),
            'decision' => SlipDecision::Allow,
            'note' => null,
        ];
    }

    public function declined(): static
    {
        return $this->state(fn () => ['decision' => SlipDecision::Decline]);
    }
}
