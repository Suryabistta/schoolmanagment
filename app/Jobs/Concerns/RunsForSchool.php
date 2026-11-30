<?php

namespace App\Jobs\Concerns;

use App\Models\School;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;

/**
 * Queued jobs run without a request host, so tenant models would throw (SchoolScope). A job using this
 * carries its school's id in $schoolId and wraps its work in runForSchool(), which sets that school as
 * current and restores the previous one (none, in a worker) afterwards. A school deleted since the job
 * was queued is skipped, and so is a closed (offboarded) one: SMS, pushes and invoices queued before the
 * school closed must not go out afterwards. A job that must still run for a closed school (its final data
 * export) overrides runsForClosedSchool(). Resolve school-dependent services inside the callback, not in
 * handle()'s signature.
 *
 * @property int $schoolId
 */
trait RunsForSchool
{
    /**
     * @param  callable(School): void  $callback
     */
    protected function runForSchool(callable $callback): void
    {
        $school = School::find($this->schoolId);
        if (! $school || ($school->isClosed() && ! $this->runsForClosedSchool())) {
            return;
        }

        // A worker lives for many jobs; drop settings remembered from an earlier job so changes are seen.
        app()->forgetInstance(SettingsService::class);

        app(CurrentSchool::class)->run($school, $callback);
    }

    /** Whether this job still runs once its school has been closed. */
    protected function runsForClosedSchool(): bool
    {
        return false;
    }
}
