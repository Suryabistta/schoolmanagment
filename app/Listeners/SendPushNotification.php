<?php

namespace App\Listeners;

use App\Events\ContentPublished;
use App\Services\Push\PushService;

/** Announces newly published notices, news and events in the mobile app (if the school has push on). */
class SendPushNotification
{
    public function __construct(private PushService $push) {}

    public function handle(ContentPublished $event): void
    {
        $this->push->announce($event->content);
    }
}
