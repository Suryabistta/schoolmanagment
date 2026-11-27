<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\SmsLog;
use App\Services\Sms\SmsService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Texts a "set your password" link (App\Services\AccountInvitations). The link opens the account to
 * whoever holds it, so its sms_logs row keeps the text without the link (the log is read by school
 * staff and by read-only platform support) and the full text travels only in this job, encrypted
 * in the queue.
 */
class SendAccountInvitationSms implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, RunsForSchool;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public int $schoolId, public int $smsLogId, public string $message) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            // An earlier attempt that stopped mid-send leaves the row "sending": delivery is unknown, so it is not sent again.
            SmsLog::whereKey($this->smsLogId)->where('status', 'sending')
                ->update(['status' => 'failed', 'error_message' => 'Sending was interrupted, so delivery is unknown.']);

            $log = SmsLog::whereKey($this->smsLogId)->where('status', 'queued')->first();
            if ($log !== null) {
                app(SmsService::class)->deliver($log, $this->message);
            }
        });
    }

    /** After the last attempt the message is not still waiting: mark it failed so the log is honest. */
    public function failed(?Throwable $exception): void
    {
        $this->runForSchool(fn () => SmsLog::whereKey($this->smsLogId)
            ->whereIn('status', ['queued', 'sending'])
            ->update(['status' => 'failed', 'error_message' => 'Could not be sent: the background job failed.']));
    }
}
