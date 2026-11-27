<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForSchool;
use App\Services\Push\PushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;

/** The app notification for a notice, news article or event that just went live (see PushService::announce()). */
class AnnouncePublishedContent implements ShouldQueue
{
    use Queueable, RunsForSchool;

    public int $timeout = 75;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    /**
     * @param  class-string<Model>  $contentType
     */
    public function __construct(public int $schoolId, public string $contentType, public int $contentId) {}

    public function handle(): void
    {
        $this->runForSchool(function () {
            $class = $this->contentType;
            $content = $class::find($this->contentId);

            if ($content) {
                app(PushService::class)->announce($content); // announces each item once; never throws
            }
        });
    }
}
