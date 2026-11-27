<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountInvitations;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * The "set your password" link from an invitation (App\Services\AccountInvitations). {user} is
 * resolved through the user scope, so a link only ever opens an account of this school.
 */
class InvitationController extends Controller
{
    public function __construct(private AccountInvitations $invitations) {}

    public function show(Request $request, User $user): View|Response
    {
        if (! $this->linkWorks($request, $user)) {
            return response()->view('auth.invitation-expired', ['area' => 'admin'], 403);
        }

        return view('auth.invitation', ['area' => 'admin', 'user' => $user, 'action' => $request->getRequestUri()]);
    }

    public function store(Request $request, User $user, AuditLogger $audit): RedirectResponse|Response
    {
        if (! $this->linkWorks($request, $user)) {
            return response()->view('auth.invitation-expired', ['area' => 'admin'], 403);
        }

        $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        $user->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
            'invited_at' => null,
            'remember_token' => Str::random(60),
        ])->save();
        $user->signOutEverywhere();
        $audit->log('user.password_set', $user);

        return redirect()->route('admin.login')
            ->withInput(['email' => $user->signInName()])
            ->with('status', __('Your password is set. Sign in with :name and your new password.', ['name' => $user->signInName()]));
    }

    private function linkWorks(Request $request, User $user): bool
    {
        return $request->hasValidSignature()
            && $user->is_active
            && $this->invitations->isCurrent($user, (string) $request->query('v'));
    }
}
