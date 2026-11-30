<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Services\Push\StaffAlerts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells the staff who must act that something is waiting for them (StaffAlerts::deliver()). */
class SendStaffAlert implements ShouldQueue
{
    use Queueable, RunsForSchool;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    /**
     * @param  'admission'|'contact'|'deposit'|'leave'  $kind  see the StaffAlerts constants
     * @param  int|null  $actorId  the staff account that caused it, which is never alerted
     */
    public function __construct(public int $schoolId, public string $kind, public int $subjectId, public ?int $actorId = null) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            app(StaffAlerts::class)->deliver($this->kind, $this->subjectId, $this->actorId); // never throws
        });
    }
}
