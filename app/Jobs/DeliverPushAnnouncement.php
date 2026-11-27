<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\PushMessage;
use App\Services\Push\PushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Delivers an announcement saved by PushService::queueAnnouncement() (status "pending"). */
class DeliverPushAnnouncement implements ShouldQueue
{
    use Queueable, RunsForSchool;

    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public int $schoolId, public int $pushMessageId) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $message = PushMessage::where('status', 'pending')->find($this->pushMessageId);

            if ($message) {
                app(PushService::class)->deliverAnnouncement($message); // never throws
            }
        });
    }
}
