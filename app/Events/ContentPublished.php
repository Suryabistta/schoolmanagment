<?php

namespace App\Events;

use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired when a news article, notice, event, etc. becomes publicly visible through the CMS.
 * Future listeners: push notifications, webhooks to a school management system, sitemap refresh.
 * (Content scheduled for later fires when it is saved; a scheduler for "goes live later" comes with push.)
 */
class ContentPublished
{
    use Dispatchable;

    public int $schoolId;

    public function __construct(public Model $content)
    {
        $this->schoolId = app(CurrentSchool::class)->getOrFail()->id;
    }
}
