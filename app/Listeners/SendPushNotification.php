<?php

namespace App\Listeners;

use App\Events\ContentPublished;
use App\Jobs\AnnouncePublishedContent;
use App\Services\Push\PushService;

/**
 * Announces newly published notices, news and events in the mobile app (if the school has push on).
 * Only the check runs here; the queue worker talks to Firebase, so publishing never waits on it.
 */
class SendPushNotification
{
    public function __construct(private PushService $push) {}

    public function handle(ContentPublished $event): void
    {
        if ($this->push->shouldAnnounce($event->content)) {
            AnnouncePublishedContent::dispatch($event->schoolId, $event->content::class, $event->content->getKey())->afterCommit();
        }
    }
}
