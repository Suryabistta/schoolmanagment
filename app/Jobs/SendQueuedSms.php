<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\SmsLog;
use App\Services\Sms\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one school's queued SMS (sms_logs rows with status "queued") through its gateway.
 * It stops starting new messages after TIME_BUDGET_SECONDS and hands the rest to a follow-up job,
 * so it always finishes inside the worker timeout, even when the gateway is slow.
 */
class SendQueuedSms implements ShouldQueue
{
    use Queueable, RunsForSchool;

    public const TIME_BUDGET_SECONDS = 45;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    /**
     * @param  list<int>  $smsLogIds
     */
    public function __construct(public int $schoolId, public array $smsLogIds) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $sms = app(SmsService::class);

            // An earlier attempt that stopped mid-send leaves rows "sending". Their delivery is unknown, so they are not sent again.
            SmsLog::whereIn('id', $this->smsLogIds)->where('status', 'sending')
                ->update(['status' => 'failed', 'error_message' => 'Sending was interrupted, so delivery is unknown.']);

            $deadline = now()->addSeconds(self::TIME_BUDGET_SECONDS);
            $logs = SmsLog::whereIn('id', $this->smsLogIds)->where('status', 'queued')->orderBy('id')->get()->values();

            foreach ($logs as $index => $log) {
                if (now()->gte($deadline)) {
                    self::dispatch($this->schoolId, $logs->slice($index)->pluck('id')->values()->all());

                    return;
                }
                $sms->deliver($log);
            }
        });
    }

    /** After the last attempt, nothing in this job is still waiting: mark it failed so the log is honest. */
    public function failed(?Throwable $exception): void
    {
        $this->runForSchool(fn () => SmsLog::whereIn('id', $this->smsLogIds)
            ->whereIn('status', ['queued', 'sending'])
            ->update(['status' => 'failed', 'error_message' => 'Could not be sent: the background job failed.']));
    }
}
