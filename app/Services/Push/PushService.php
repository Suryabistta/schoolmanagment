<?php

namespace App\Services\Push;

use App\Jobs\DeliverPushAnnouncement;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\PushMessage;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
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

    /**
     * Private topic for one student's family (absence alerts). Contains a keyed hash, so it cannot be
     * guessed from the student id; only the signed-in parents get it from the portal API.
     */
    public static function studentTopic(Student $student): string
    {
        $hash = substr(hash_hmac('sha256', 'student-topic|'.$student->school_id.'|'.$student->id, (string) config('app.key')), 0, 20);

        return 'school-'.$student->school_id.'-student-'.$student->id.'-'.$hash;
    }

    /** Private topic for one section's families (class announcements). Same idea as studentTopic(). */
    public static function sectionTopic(Section $section): string
    {
        $hash = substr(hash_hmac('sha256', 'section-topic|'.$section->school_id.'|'.$section->id, (string) config('app.key')), 0, 20);

        return 'school-'.$section->school_id.'-section-'.$section->id.'-'.$hash;
    }

    /** True if this item would be announced automatically (module on, type switched on, not yet announced). */
    public function shouldAnnounce(Model $content): bool
    {
        $config = self::CONTENT[$content::class] ?? null;

        // Class-only notices are never pushed school-wide.
        if ($content instanceof Notice && ! $content->isForEveryone()) {
            return false;
        }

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

        if (method_exists($content, 'imageUrl') && ($image = $content->imageUrl())) {
            $message->update(['image' => $image]);
        }

        return $this->deliver($message, [
            'type' => Str::singular($channel),
            'slug' => $content->slug,
            'api_url' => public_url(route($route, $content->slug, false)),
            'web_url' => public_url(route($channel === 'news' ? 'news.show' : "{$channel}.show", $content, false)),
        ]);
    }

    /**
     * A message written by school staff, e.g. "School closed tomorrow due to heavy rain".
     * Optional: a link opened on tap, an image shown in the notification, and one class or section
     * as the audience (default: everyone with the app).
     */
    public function sendAnnouncement(string $title, string $body, User $sender, ?string $link = null, ?string $image = null, ?SchoolClass $class = null, ?Section $section = null): PushMessage
    {
        return $this->deliverAnnouncement($this->createAnnouncement($title, $body, $sender, $link, $image, $class, $section));
    }

    /**
     * Same as sendAnnouncement(), but the queue worker delivers it: the message is returned "pending"
     * straight away, so the sender's request never waits on Firebase.
     */
    public function queueAnnouncement(string $title, string $body, User $sender, ?string $link = null, ?string $image = null, ?SchoolClass $class = null, ?Section $section = null): PushMessage
    {
        $message = $this->createAnnouncement($title, $body, $sender, $link, $image, $class, $section);
        DeliverPushAnnouncement::dispatch($message->school_id, $message->id)->afterCommit();

        return $message;
    }

    public function deliverAnnouncement(PushMessage $message): PushMessage
    {
        return $this->deliver($message, array_filter(['type' => 'announcement', 'id' => (string) $message->id, 'url' => $message->link_url]));
    }

    private function createAnnouncement(string $title, string $body, User $sender, ?string $link, ?string $image, ?SchoolClass $class, ?Section $section): PushMessage
    {
        return PushMessage::create([
            'channel' => 'announcements',
            'title' => $title,
            'body' => $body,
            'link_url' => $link,
            'image' => $image,
            'school_class_id' => $section?->school_class_id ?? $class?->id,
            'section_id' => $section?->id,
            'sent_by' => $sender->id,
            'status' => 'pending',
        ]);
    }

    public function announcementsSentToday(): int
    {
        return PushMessage::where('channel', 'announcements')->where('created_at', '>=', now()->startOfDay())->count();
    }

    /** @return list<string> everyone's channel topic, or the private topics of the targeted sections */
    private function topicsFor(PushMessage $message): array
    {
        if ($message->isForEveryone()) {
            return [self::topic($message->school_id, $message->channel)];
        }
        $sections = $message->section_id
            ? Section::whereKey($message->section_id)->get()
            : Section::where('school_class_id', $message->school_class_id)->get();

        return $sections->map(fn (Section $s) => self::sectionTopic($s))->all();
    }

    private function deliver(PushMessage $message, array $data): PushMessage
    {
        if (! $this->fcm->isConfigured()) {
            $message->update(['status' => 'skipped', 'error' => 'Push notifications are not set up on the server yet.']);

            return $message;
        }

        try {
            $payload = [...$data, 'school' => (string) $message->school_id, 'channel' => $message->channel];
            foreach ($this->topicsFor($message) as $topic) {
                $this->fcm->sendToTopic($topic, $message->title, $message->body, $payload, $message->imageUrl());
            }
            $message->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        } catch (Throwable $e) {
            report($e);
            $message->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 490)]);
        }

        return $message;
    }
}
