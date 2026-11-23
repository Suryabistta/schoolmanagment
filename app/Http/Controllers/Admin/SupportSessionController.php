<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Tenancy\UserScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** School side of platform support access (see Console\SupportAccessController). */
class SupportSessionController extends Controller
{
    public function enter(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        // One use only: the same link cannot be replayed within its lifetime.
        abort_unless(Cache::add('support-link:'.sha1($request->query('signature')), true, now()->addMinutes(5)), 403, 'This support link was already used.');
        $by = User::withoutGlobalScope(UserScope::class)->whereNull('school_id')->find($request->integer('by'));
        abort_unless($by?->isPlatformUser() && $user->isSchoolAdmin() && $user->is_active, 403);

        Auth::login($user);
        $request->session()->regenerate();
        session(['support_by' => $by->name.' ('.$by->email.')']);
        $audit->log('support.session_started', $user, ['platform_user' => $by->email]);

        return redirect()->route('admin.dashboard');
    }

    public function end(Request $request, AuditLogger $audit): RedirectResponse
    {
        if ($by = session('support_by')) {
            $audit->log('support.session_ended', $request->user(), ['platform_user' => $by]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Support session ended.');
    }
}
