<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Turning two-factor sign-in on (scan a QR code, type a code to confirm, note the recovery codes)
 * and off (current password + a code). Console: required, and the only page reachable until it is on.
 * School admin: optional, under My account.
 */
class TwoFactorController extends Controller
{
    /** The secret being set up lives (encrypted) in this session until a code confirms it. */
    private const SETUP_SECRET = 'two_factor_setup_secret';

    public function show(Request $request, TwoFactorService $twoFactor): View
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return view('auth.two-factor', ['area' => auth_area(), 'user' => $user, 'recoveryCodesLeft' => $twoFactor->recoveryCodesLeft($user)]);
        }

        $secret = $this->setupSecret($request);

        return view('auth.two-factor', [
            'area' => auth_area(),
            'user' => $user,
            'qrCode' => $twoFactor->qrCode($user, $secret),
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function store(Request $request, TwoFactorService $twoFactor, AuditLogger $audit): View|RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route(auth_area().'.two-factor.show');
        }

        $secret = $this->setupSecret($request);
        $step = Totp::verify($secret, $request->string('code')->toString());
        if ($step === null) {
            throw ValidationException::withMessages(['code' => __('That code did not match. Check the time on your phone and type the code that is showing now.')]);
        }

        $recoveryCodes = $twoFactor->enable($user, $secret, $step);
        $request->session()->forget(self::SETUP_SECRET);
        $audit->log('two_factor.enabled', $user);

        // Shown in this response only: they are stored hashed and never shown again.
        return view('auth.two-factor', ['area' => auth_area(), 'user' => $user, 'recoveryCodes' => $recoveryCodes, 'recoveryCodesLeft' => count($recoveryCodes)]);
    }

    public function destroy(Request $request, TwoFactorService $twoFactor, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'code' => ['required', 'string', 'max:30'],
        ]);
        $user = $request->user();

        if (! $twoFactor->verify($user, $request->string('code')->toString())) {
            throw ValidationException::withMessages(['code' => __('That code did not work. Use the current code from your authenticator app, or a recovery code.')]);
        }

        $twoFactor->disable($user);
        $audit->log('two_factor.disabled', $user);

        return redirect()->route(auth_area().'.two-factor.show')->with('success', 'Two-factor sign-in is off.');
    }

    private function setupSecret(Request $request): string
    {
        try {
            return Crypt::decryptString((string) $request->session()->get(self::SETUP_SECRET));
        } catch (DecryptException) {
            // None yet (or unreadable after a key change): start a new one.
        }

        $secret = Totp::generateSecret();
        $request->session()->put(self::SETUP_SECRET, Crypt::encryptString($secret));

        return $secret;
    }
}
