<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Forgot password (console and school admin). Asking for a link answers the same, in the same time, for
 * every address: the email goes out from the queue (ResetPasswordLink), and an address without an
 * account costs the same token hashing a real one does.
 */
class PasswordResetController extends Controller
{
    /** The least time a "send me a link" request takes (what Laravel's password broker uses). */
    private const MIN_RESPONSE_MICROSECONDS = 200_000;

    public function requestForm(): View
    {
        return view('auth.forgot-password', ['area' => auth_area()]);
    }

    public function sendLink(Request $request, Timebox $timebox): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        $timebox->call(fn () => $this->queueResetLink((string) $request->input('email')), self::MIN_RESPONSE_MICROSECONDS);

        // Same response whether or not the account exists (prevents account enumeration).
        return back()->with('status', 'If that email belongs to an administrator, a reset link has been sent.');
    }

    /**
     * The broker's sendResetLink() steps, with the email queued and the link built here (the worker does not
     * know this host). No account, or a link already sent in the last minute: the same hashing as storing a
     * token, so neither answers faster than a real request.
     */
    private function queueResetLink(string $email): void
    {
        $broker = Password::broker();
        $user = $broker->getUser(['email' => $email]);

        if (! $user instanceof User || $broker->getRepository()->recentlyCreatedToken($user)) {
            Hash::make(Str::random(64));

            return;
        }

        $user->notify(new ResetPasswordLink($broker->createToken($user), $user));
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['area' => auth_area(), 'token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
                // Whoever had the old password is signed out of every browser and the app.
                $user->signOutEverywhere();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // One message for an unknown email and a wrong or old link, so this form never confirms an account.
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('This reset link has expired or does not match that email. Ask for a new link.')]);
        }

        return redirect()->route(auth_area().'.login')->with('status', __($status));
    }
}
