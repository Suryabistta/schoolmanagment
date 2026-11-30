<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountInvitations;
use App\Services\AuditLogger;
use App\Services\Platform\SupportSession;
use App\Services\SignedLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The "set your password" link from an invitation (App\Services\AccountInvitations). {user} is
 * looked up through the user scope, so a link only ever opens an account of this school.
 * Any link that does not work (bad signature, unknown or deactivated account, already used)
 * gets the same "no longer works" page, so the link cannot be used to learn which accounts exist.
 * The signature is checked as ValidateSchoolSignature checks it (SignedLinks), so a link made on the
 * subdomain still opens after the redirect to the school's own domain.
 * A browser in a read-only platform support session cannot set a password through a link.
 */
class InvitationController extends Controller
{
    public function __construct(private AccountInvitations $invitations, private SignedLinks $links) {}

    public function show(Request $request, string $user): View|Response
    {
        $account = $this->invitedAccount($request, $user);
        if ($account === null) {
            return $this->linkExpired();
        }

        return view('auth.invitation', ['area' => 'admin', 'user' => $account, 'action' => $request->getRequestUri()]);
    }

    public function store(Request $request, string $user, AuditLogger $audit, SupportSession $support): RedirectResponse|Response
    {
        $account = $this->invitedAccount($request, $user);
        if ($account === null) {
            return $this->linkExpired();
        }

        if ($support->current($request) !== null) {
            throw ValidationException::withMessages(['password' => __('Support sessions are read-only: no password was set. End the support session to use this link.')]);
        }

        $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        $account->forceFill([
            'password' => $request->input('password'),
            'must_change_password' => false,
            'invited_at' => null,
            'remember_token' => Str::random(60),
        ])->save();
        $account->signOutEverywhere();
        $audit->log('user.password_set', $account);

        return redirect()->route('admin.login')
            ->withInput(['email' => $account->signInName()])
            ->with('status', __('Your password is set. Sign in with :name and your new password.', ['name' => $account->signInName()]));
    }

    /** The account the link is for, while the link still works; the signature is checked before any lookup. */
    private function invitedAccount(Request $request, string $userId): ?User
    {
        if (! $this->links->hasValidSignature($request)) {
            return null;
        }

        $user = User::where('is_active', true)->find($userId);

        return $user !== null && $this->invitations->isCurrent($user, (string) $request->query('v')) ? $user : null;
    }

    private function linkExpired(): Response
    {
        return response()->view('auth.invitation-expired', ['area' => 'admin'], 403);
    }
}
