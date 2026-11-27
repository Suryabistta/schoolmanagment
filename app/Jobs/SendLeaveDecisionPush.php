<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\LeaveRequest;
use App\Services\Leave\LeaveService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells a family that their child's leave request was approved or not (LeaveService::pushDecision()). */
class SendLeaveDecisionPush implements ShouldQueue
{
    use Queueable, RunsForSchool;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public int $schoolId, public int $leaveRequestId) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $leave = LeaveRequest::find($this->leaveRequestId);

            if ($leave) {
                app(LeaveService::class)->pushDecision($leave); // never throws
            }
        });
    }
}
