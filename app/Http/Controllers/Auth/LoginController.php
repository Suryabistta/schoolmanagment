<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Platform\SupportSession;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Staff sign-in (console and school admin): email or mobile number + password, then, when two-factor is on, a code from
 * the authenticator app or a recovery code. Between the two steps the session only holds a short-lived
 * "password was right" marker; the person is not signed in until the code checks out.
 */
class LoginController extends Controller
{
    /** Wrong passwords allowed per account and address before a pause. */
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    /** Wrong passwords allowed per account from all addresses together (guesses spread over many addresses). */
    private const MAX_ACCOUNT_ATTEMPTS = 20;

    private const ACCOUNT_DECAY_SECONDS = 900;

    /** Wrong codes allowed per account before a pause (a stolen password alone must not let codes be guessed). */
    private const MAX_CODE_ATTEMPTS = 5;

    private const CODE_DECAY_SECONDS = 900;

    /** Minutes to type the code after the password. */
    private const PENDING_MINUTES = 5;

    private const PENDING = 'two_factor_login';

    public function create(): View
    {
        return view('auth.login', ['area' => auth_area()]);
    }

    public function store(LoginRequest $request, AuditLogger $audit): RedirectResponse
    {
        $key = $request->throttleKey();
        $accountKey = $request->accountThrottleKey();
        // Counted for every sign-in name, known or not, so a pause never tells whether an account exists.
        $this->ensureNotThrottled('email', [$key => self::MAX_ATTEMPTS, $accountKey => self::MAX_ACCOUNT_ATTEMPTS]);

        $credentials = $request->credentials();
        $guard = Auth::guard('web');

        if (! $guard->validate($credentials)) {
            if ($guard->getLastAttempted() === null) {
                $this->checkAgainstDummyHash($credentials['password']);
            }
            RateLimiter::hit($key, self::DECAY_SECONDS);
            RateLimiter::hit($accountKey, self::ACCOUNT_DECAY_SECONDS);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        RateLimiter::clear($accountKey);
        /** @var User $user */
        $user = $guard->getLastAttempted();
        // What Auth::attempt() would do: upgrade an old password hash while the plain password is at hand.
        if (config('hashing.rehash_on_login', true)) {
            $guard->getProvider()->rehashPasswordIfRequired($user, $credentials);
        }

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put(self::PENDING, [
                'user_id' => $user->id,
                'remember' => $request->boolean('remember'),
                'expires_at' => now()->addMinutes(self::PENDING_MINUTES)->getTimestamp(),
            ]);

            return redirect()->route(auth_area().'.two-factor.challenge');
        }

        return $this->signIn($request, $user, $request->boolean('remember'), $audit);
    }

    /** Second step: the code form. */
    public function challenge(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route(auth_area().'.login');
        }

        return view('auth.two-factor-challenge', ['area' => auth_area()]);
    }

    public function verifyChallenge(Request $request, TwoFactorService $twoFactor, AuditLogger $audit): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:30']]);

        $user = $this->pendingUser($request);
        if ($user === null) {
            return redirect()->route(auth_area().'.login')->withErrors(['email' => 'That took too long. Sign in again.']);
        }

        $key = 'two-factor:'.$user->id;
        $this->ensureNotThrottled('code', [$key => self::MAX_CODE_ATTEMPTS]);

        if (! $twoFactor->verify($user, $request->string('code')->toString())) {
            RateLimiter::hit($key, self::CODE_DECAY_SECONDS);

            throw ValidationException::withMessages(['code' => __('That code did not work. Use the current code from your authenticator app, or a recovery code.')]);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull(self::PENDING)['remember'];

        return $this->signIn($request, $user, $remember, $audit);
    }

    public function destroy(Request $request, SupportSession $support, AuditLogger $audit): RedirectResponse
    {
        // Signing out of a support session ends it, with the end entry in the school's audit log.
        $support->end($request, $audit, 'signed_out');

        return redirect()->route(auth_area().'.login');
    }

    private function signIn(Request $request, User $user, bool $remember, AuditLogger $audit): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('login', $user);

        return redirect()->intended(route(auth_area().'.dashboard'));
    }

    /**
     * Refuses the attempt while any of the limits is used up, saying how long to wait (the longest pause).
     *
     * @param  array<string, int>  $limits  rate limiter key => attempts allowed
     *
     * @throws ValidationException
     */
    private function ensureNotThrottled(string $field, array $limits): void
    {
        $seconds = collect($limits)
            ->filter(fn (int $maxAttempts, string $key) => RateLimiter::tooManyAttempts($key, $maxAttempts))
            ->keys()
            ->map(fn (string $key) => RateLimiter::availableIn($key))
            ->max();

        if ($seconds !== null) {
            throw ValidationException::withMessages([
                $field => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
            ]);
        }
    }

    /**
     * When no active account matches, the guard skips the password check: do the same work anyway, at the
     * configured cost, so the response time does not tell which emails and mobile numbers have accounts.
     */
    private function checkAgainstDummyHash(string $password): void
    {
        Hash::check($password, '$2y$'.sprintf('%02d', (int) config('hashing.bcrypt.rounds', 12)).'$'.str_repeat('a', 53));
    }

    /** The account whose password was right a moment ago, if the code step has not expired. */
    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING);
        if (! is_array($pending) || $pending['expires_at'] < now()->getTimestamp()) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        // The user scope keeps this on the host the password was typed on (a school's user, or platform staff).
        return User::where('is_active', true)->find($pending['user_id']);
    }
}
