<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Platform\SupportSession;
use App\Tenancy\UserScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * School side of platform support access (see Console\SupportAccessController). The session is
 * read-only and capped at SupportSession::MAX_MINUTES (middleware EnforceSupportSession).
 */
class SupportSessionController extends Controller
{
    public function enter(Request $request, User $user, AuditLogger $audit, SupportSession $support): RedirectResponse
    {
        // One use only: the same link cannot be replayed within its lifetime.
        abort_unless(Cache::add('support-link:'.sha1($request->query('signature')), true, now()->addMinutes(5)), 403, 'This support link was already used.');
        $by = User::withoutGlobalScope(UserScope::class)->whereNull('school_id')->find($request->integer('by'));
        abort_unless($by?->isPlatformUser() && $user->isSchoolAdmin() && $user->is_active, 403);

        Auth::login($user);
        $request->session()->regenerate();
        $support->begin($request, $by);
        $audit->log('support.session_started', $user, ['platform_user' => $by->email, 'minutes' => SupportSession::MAX_MINUTES]);

        return redirect()->route('admin.dashboard');
    }

    public function end(Request $request, AuditLogger $audit, SupportSession $support): RedirectResponse
    {
        $support->end($request, $audit, 'ended');

        return redirect()->route('admin.login')->with('success', 'Support session ended.');
    }
}
