<?php

namespace App\Http\Controllers\Console;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\AuditLogger;
use App\Tenancy\UserScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Platform owner → "open this school's admin as support". Issues a one-time link valid for two minutes
 * on the school's own host; the school-side controller (Admin\SupportSessionController) signs in as
 * the school's first active admin, marks the session as support (read-only, 30 minutes at most) and
 * logs it in the school's audit log, where every entry of the session names the platform user.
 */
class SupportAccessController extends Controller
{
    public function __invoke(Request $request, School $school, AuditLogger $audit): RedirectResponse
    {
        abort_unless($school->isAccessible(), 422, 'This school is suspended; reactivate it first.');
        $admin = User::withoutGlobalScope(UserScope::class)
            ->where('school_id', $school->id)->where('role', Role::SchoolAdmin->value)->where('is_active', true)
            ->orderBy('id')->first();
        if (! $admin) {
            return back()->with('error', 'This school has no active school admin to sign in as.');
        }

        $path = URL::temporarySignedRoute('admin.support.enter', now()->addMinutes(2), [
            'user' => $admin->id,
            'by' => $request->user()->id,
            'nonce' => bin2hex(random_bytes(8)),
        ], absolute: false);
        $audit->log('platform.support_link_created', $school, ['as' => $admin->email]);

        return redirect()->away(rtrim($school->url('/'), '/').$path);
    }
}
