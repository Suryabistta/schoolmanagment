<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushMessage;
use App\Rules\ImagePixelLimit;
use App\Services\AuditLogger;
use App\Services\MediaService;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\SettingsService;
use App\Support\ClassAudience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * App notifications: automatic-send switches, custom announcements and the history. School admins only.
 * Announcements are queued (PushService::queueAnnouncement()): the page answers straight away and the
 * queue worker sends them to Firebase, so the history shows "Queued" until then.
 */
class PushController extends Controller
{
    private const AUTO = ['push_auto_notices' => 'notices', 'push_auto_news' => 'news', 'push_auto_events' => 'events'];

    public function __construct(private PushService $push, private SettingsService $settings) {}

    public function index(FcmClient $fcm): View
    {
        return view('admin.push.index', [
            'messages' => PushMessage::with(['sender', 'pushable', 'schoolClass', 'section.schoolClass'])->latest('id')->paginate(20),
            'audiences' => ClassAudience::options(),
            'auto' => collect(self::AUTO)->filter(fn ($module) => module_enabled($module))
                ->map(fn ($module, $key) => $this->settings->get($key) === '1'),
            'configured' => $fcm->isConfigured(),
            'remaining' => max(0, PushService::DAILY_ANNOUNCEMENT_LIMIT - $this->push->announcementsSentToday()),
        ]);
    }

    public function updateSettings(Request $request, AuditLogger $audit): RedirectResponse
    {
        $values = collect(self::AUTO)->filter(fn ($module) => module_enabled($module))
            ->map(fn ($module, $key) => $request->boolean($key) ? '1' : '0')->all();

        $this->settings->set($values);
        $audit->log('push.settings_updated', null, $values);

        return back()->with('success', 'Notification settings saved.');
    }

    public function store(Request $request, AuditLogger $audit, MediaService $media, FcmClient $fcm): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:65'],
            'body' => ['required', 'string', 'max:240'],
            'link_url' => ['nullable', 'url:https,http', 'max:500'],
            // Shown inside the notification; phones fetch it, so keep it small.
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=300,min_height=150', new ImagePixelLimit],
            'audience' => ['nullable', 'string', ClassAudience::RULE],
        ], [], ['link_url' => 'link', 'image' => 'image']);

        if ($this->push->announcementsSentToday() >= PushService::DAILY_ANNOUNCEMENT_LIMIT) {
            return back()->withInput()->withErrors(['body' => __('You have sent :count announcements today. Try again tomorrow.', ['count' => PushService::DAILY_ANNOUNCEMENT_LIMIT])]);
        }

        [$class, $section] = ClassAudience::resolve($data['audience'] ?? null);
        $image = $request->hasFile('image') ? $media->storeImage($request->file('image'), 'push', 1024, 85) : null;

        $message = $this->push->queueAnnouncement($data['title'], $data['body'], $request->user(), $data['link_url'] ?? null, $image, $class, $section);
        $audit->log('push.announcement_queued', $message);

        // Without Firebase the worker marks it "Not sent"; say so now rather than "queued".
        if (! $fcm->isConfigured()) {
            return redirect()->route('admin.push.index')->with('error', __('Saved, but not sent: push notifications are not set up on the server yet.'));
        }

        return redirect()->route('admin.push.index')->with('success', $message->isForEveryone()
            ? __('Queued for everyone with the app — it goes out in a moment.')
            : __('Queued for parents of :audience — it goes out in a moment.', ['audience' => $message->audienceLabel()]));
    }
}
