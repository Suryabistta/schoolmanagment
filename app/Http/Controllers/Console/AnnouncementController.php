<?php

namespace App\Http\Controllers\Console;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Mail\PlatformAnnouncementMail;
use App\Models\PlatformAnnouncement;
use App\Models\User;
use App\Services\AuditLogger;
use App\Tenancy\UserScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** Platform owner: messages shown to every school's admins, optionally also emailed. */
class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('console.announcements', ['announcements' => PlatformAnnouncement::latest()->paginate(20)]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:1000'],
            'level' => ['required', 'in:info,warning'],
            'ends_at' => ['nullable', 'date', 'after:now'],
            'email' => ['boolean'],
        ]);
        $announcement = PlatformAnnouncement::create([...collect($data)->except('email')->all(), 'created_by' => $request->user()->id]);
        $audit->log('platform.announcement_created', $announcement);

        $sent = 0;
        if ($request->boolean('email')) {
            // Bcc batches per language, so each admin gets the email in their own (User::preferredLocale()).
            User::withoutGlobalScope(UserScope::class)->whereNotNull('school_id')
                ->where('role', Role::SchoolAdmin->value)->where('is_active', true)->whereNotNull('email')
                ->whereHas('school', fn ($q) => $q->where('status', '!=', 'suspended'))
                ->get(['id', 'email', 'locale'])
                ->groupBy(fn (User $admin) => $admin->preferredLocale())
                ->each(function ($admins, string $locale) use ($announcement, &$sent) {
                    $admins->pluck('email')->unique()->chunk(50)->each(function ($emails) use ($announcement, $locale, &$sent) {
                        Mail::to(config('mail.from.address'))->bcc($emails->all())->locale($locale)->queue(new PlatformAnnouncementMail($announcement));
                        $sent += $emails->count();
                    });
                });
        }

        return back()->with('success', $sent ? __('Announcement published and emailed to :count school admins.', ['count' => $sent]) : __('Announcement published.'));
    }

    public function destroy(PlatformAnnouncement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Announcement removed.');
    }
}
