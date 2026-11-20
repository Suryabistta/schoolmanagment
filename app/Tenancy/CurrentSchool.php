<?php

namespace App\Tenancy;

use App\Models\School;

/**
 * Holds the school the current request (or job/command) runs for.
 * Bound as a singleton; set by IdentifyTenant or by run().
 */
class CurrentSchool
{
    private ?School $school = null;

    public function set(?School $school): void
    {
        $this->school = $school;
    }

    public function get(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    public function check(): bool
    {
        return $this->school !== null;
    }

    public function getOrFail(): School
    {
        return $this->school ?? throw new TenantNotResolvedException;
    }

    /** Run a callback as a given school, restoring the previous one afterwards. */
    public function run(School $school, callable $callback): mixed
    {
        $previous = $this->school;
        $this->school = $school;

        try {
            return $callback($school);
        } finally {
            $this->school = $previous;
        }
    }
}
