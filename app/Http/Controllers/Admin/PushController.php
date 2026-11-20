<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushMessage;
use App\Services\AuditLogger;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\SettingsService;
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
            'messages' => PushMessage::with(['sender', 'pushable'])->latest('id')->paginate(20),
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

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:65'],
            'body' => ['required', 'string', 'max:240'],
        ]);

        if ($this->push->announcementsSentToday() >= PushService::DAILY_ANNOUNCEMENT_LIMIT) {
            return back()->withInput()->withErrors(['body' => 'You have sent '.PushService::DAILY_ANNOUNCEMENT_LIMIT.' announcements today. Try again tomorrow.']);
        }

        $message = $this->push->sendAnnouncement($data['title'], $data['body'], $request->user());
        $audit->log('push.announcement_sent', $message);

        return match ($message->status) {
            'sent' => redirect()->route('admin.push.index')->with('success', 'Announcement sent to the app.'),
            'skipped' => redirect()->route('admin.push.index')->with('error', 'Saved, but not sent: push notifications are not set up on the server yet.'),
            default => redirect()->route('admin.push.index')->with('error', 'The announcement could not be sent. '.$message->error),
        };
    }
}
