<?php

namespace App\Services\Push;

use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\PushMessage;
use App\Models\School;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Throwable;

/**
 * School → parents' phones. Uses FCM topics: the app subscribes to "school-{id}-{channel}",
 * so one request reaches every phone and the platform stores no device data about families.
 * Every attempt is recorded in push_messages; sending never throws, so publishing never fails because of push.
 */
class PushService
{
    /** Custom announcements a school may send per day, so parents aren't flooded. */
    public const DAILY_ANNOUNCEMENT_LIMIT = 10;

    /** content model => [channel, setting, api route, label] */
    private const CONTENT = [
        Notice::class => ['notices', 'push_auto_notices', 'api.notices.show', 'New notice'],
        NewsArticle::class => ['news', 'push_auto_news', 'api.news.show', 'News'],
        Event::class => ['events', 'push_auto_events', 'api.events.show', 'Event'],
    ];

    public function __construct(private FcmClient $fcm, private SettingsService $settings) {}

    public static function topic(School|int $school, string $channel): string
    {
        return 'school-'.($school instanceof School ? $school->id : $school).'-'.$channel;
    }

    /** True if this item would be announced automatically (module on, type switched on, not yet announced). */
    public function shouldAnnounce(Model $content): bool
    {
        $config = self::CONTENT[$content::class] ?? null;

        return $config
            && module_enabled('push')
            && $this->settings->get($config[1]) === '1'
            && ! PushMessage::where('pushable_type', $content->getMorphClass())->where('pushable_id', $content->getKey())->exists();
    }

    /** Automatic notification for a notice, news article or event that just went live. */
    public function announce(Model $content): ?PushMessage
    {
        if (! $this->shouldAnnounce($content)) {
            return null;
        }
        [$channel, , $route, $label] = self::CONTENT[$content::class];
        $school = $this->settings->get('school_name');

        try {
            $message = PushMessage::create([
                'channel' => $channel,
                'title' => Str::limit((string) $school, 100, ''),
                'body' => Str::limit($label.': '.$content->title, 250),
                'pushable_type' => $content->getMorphClass(),
                'pushable_id' => $content->getKey(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // announced by a parallel request or the scheduler
        }

        return $this->deliver($message, [
            'type' => Str::singular($channel),
            'slug' => $content->slug,
            'api_url' => public_url(route($route, $content->slug, false)),
            'web_url' => public_url(route($channel === 'news' ? 'news.show' : "{$channel}.show", $content, false)),
        ]);
    }

    /** A message written by school staff, e.g. "School closed tomorrow due to heavy rain". */
    public function sendAnnouncement(string $title, string $body, User $sender): PushMessage
    {
        $message = PushMessage::create([
            'channel' => 'announcements',
            'title' => $title,
            'body' => $body,
            'sent_by' => $sender->id,
        ]);

        return $this->deliver($message, ['type' => 'announcement', 'id' => (string) $message->id]);
    }

    public function announcementsSentToday(): int
    {
        return PushMessage::where('channel', 'announcements')->where('created_at', '>=', now()->startOfDay())->count();
    }

    private function deliver(PushMessage $message, array $data): PushMessage
    {
        if (! $this->fcm->isConfigured()) {
            $message->update(['status' => 'skipped', 'error' => 'Push notifications are not set up on the server yet.']);

            return $message;
        }

        try {
            $this->fcm->sendToTopic(self::topic($message->school_id, $message->channel), $message->title, $message->body, [
                ...$data,
                'school' => (string) $message->school_id,
                'channel' => $message->channel,
            ]);
            $message->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        } catch (Throwable $e) {
            report($e);
            $message->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 490)]);
        }

        return $message;
    }
}
