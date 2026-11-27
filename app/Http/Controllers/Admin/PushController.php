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

/** App notifications: automatic-send switches, custom announcements and the history. School admins only. */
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

    public function store(Request $request, AuditLogger $audit, MediaService $media): RedirectResponse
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
            return back()->withInput()->withErrors(['body' => 'You have sent '.PushService::DAILY_ANNOUNCEMENT_LIMIT.' announcements today. Try again tomorrow.']);
        }

        [$class, $section] = ClassAudience::resolve($data['audience'] ?? null);
        $image = $request->hasFile('image') ? $media->storeImage($request->file('image'), 'push', 1024, 85) : null;

        $message = $this->push->sendAnnouncement($data['title'], $data['body'], $request->user(), $data['link_url'] ?? null, $image, $class, $section);
        $audit->log('push.announcement_sent', $message);

        return match ($message->status) {
            'sent' => redirect()->route('admin.push.index')->with('success', 'Announcement sent to '.($message->isForEveryone() ? 'everyone with the app' : 'parents of '.$message->audienceLabel()).'.'),
            'skipped' => redirect()->route('admin.push.index')->with('error', 'Saved, but not sent: push notifications are not set up on the server yet.'),
            default => redirect()->route('admin.push.index')->with('error', 'The announcement could not be sent. '.$message->error),
        };
    }
}
