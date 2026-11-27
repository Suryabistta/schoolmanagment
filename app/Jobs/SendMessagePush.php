<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Models\Conversation;
use App\Services\Messaging\ConversationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells the other side of a parent–teacher conversation that a message arrived (ConversationService::pushNewMessage()). */
class SendMessagePush implements ShouldQueue
{
    use Queueable, RunsForSchool;

    /** Below the queue's retry_after (90 s), so a running job is never given to a second worker. */
    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    /**
     * @param  'guardian'|'staff'  $side  who wrote the message (the push goes to the other side)
     */
    public function __construct(public int $schoolId, public int $conversationId, public string $side) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $conversation = Conversation::find($this->conversationId);

            if ($conversation) {
                app(ConversationService::class)->pushNewMessage($conversation, $this->side); // never throws
            }
        });
    }
}
