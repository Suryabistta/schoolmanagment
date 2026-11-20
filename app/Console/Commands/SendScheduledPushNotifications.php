<?php

namespace App\Console\Commands;

use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\School;
use App\Services\ModuleManager;
use App\Services\Push\PushService;
use App\Tenancy\CurrentSchool;
use Illuminate\Console\Command;

/**
 * News and notices scheduled for later go live without anyone saving them, so no ContentPublished
 * event fires. This picks up anything that went live in the last two hours and wasn't announced yet.
 * The two-hour window stops a school's whole archive being pushed when it first turns push on.
 * Runs every five minutes from the scheduler (routes/console.php).
 */
class SendScheduledPushNotifications extends Command
{
    protected $signature = 'push:send-scheduled';

    protected $description = 'Send app notifications for scheduled news and notices that have just gone live';

    public function handle(CurrentSchool $current, ModuleManager $modules): int
    {
        $sent = 0;

        School::query()->with(['plan', 'moduleOverrides'])->each(function (School $school) use ($current, $modules, &$sent) {
            if (! $school->isAccessible() || ! $modules->enabled('push', $school)) {
                return;
            }

            $current->run($school, function () use (&$sent) {
                $push = app(PushService::class);
                foreach ([Notice::class, NewsArticle::class] as $model) {
                    $model::published()
                        ->where('published_at', '>=', now()->subHours(2))
                        ->get()
                        ->each(function ($item) use ($push, &$sent) {
                            $sent += $push->announce($item) ? 1 : 0;
                        });
                }
            });
        });

        $this->info("Announced {$sent} item(s).");

        return self::SUCCESS;
    }
}
