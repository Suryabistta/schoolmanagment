<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Services\Attendance\AbsenceAlerts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

/**
 * Tells parents their child was marked absent (push, and SMS if switched on), after the register is saved.
 * Children not reached within TIME_BUDGET_SECONDS go to a follow-up job.
 */
class SendAbsenceAlerts implements ShouldQueue
{
    use Queueable, RunsForSchool;

    public const TIME_BUDGET_SECONDS = 45;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    /**
     * @param  list<int>  $enrollmentIds  enrollments that were just marked absent
     * @param  string  $date  Y-m-d of the register
     */
    public function __construct(public int $schoolId, public array $enrollmentIds, public string $date) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $left = app(AbsenceAlerts::class)->send(
                $this->enrollmentIds,
                Carbon::parse($this->date)->startOfDay(),
                now()->addSeconds(self::TIME_BUDGET_SECONDS),
            );

            if ($left !== []) {
                self::dispatch($this->schoolId, $left, $this->date);
            }
        });
    }
}
