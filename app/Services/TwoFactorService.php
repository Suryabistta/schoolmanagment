<?php

namespace App\Services;

use App\Models\User;
use App\Support\Totp;
use App\Tenancy\UserScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Two-factor sign-in for staff: a code from an authenticator app (App\Support\Totp) after the password,
 * or one of 8 single-use recovery codes when the phone is lost. Each authenticator code works once.
 */
class TwoFactorService
{
    public const RECOVERY_CODES = 8;

    /**
     * Turns two-factor on with the secret the person just proved they scanned ($step: the time step of
     * the code they typed, so that same code cannot sign in again).
     *
     * @return list<string> the recovery codes, to show once (only their hashes are stored)
     */
    public function enable(User $user, string $secret, int $step): array
    {
        $codes = collect(range(1, self::RECOVERY_CODES))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map($this->hashRecoveryCode(...), $codes),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_used_step' => $step,
        ])->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_step' => null,
        ])->save();
    }

    /** A current authenticator code (each works once) or an unused recovery code (then used up). */
    public function verify(User $user, string $code): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        // Locked re-read: two requests racing with the same code cannot both pass.
        return DB::transaction(function () use ($user, $code) {
            $fresh = User::withoutGlobalScope(UserScope::class)->lockForUpdate()->findOrFail($user->id);

            $step = Totp::verify($fresh->two_factor_secret, $code, $fresh->two_factor_last_used_step);
            if ($step !== null) {
                $fresh->forceFill(['two_factor_last_used_step' => $step])->save();

                return true;
            }

            $remaining = $fresh->two_factor_recovery_codes ?? [];
            $index = array_search($this->hashRecoveryCode($code), $remaining, true);
            if ($index === false) {
                return false;
            }
            unset($remaining[$index]);
            $fresh->forceFill(['two_factor_recovery_codes' => array_values($remaining)])->save();

            return true;
        });
    }

    public function recoveryCodesLeft(User $user): int
    {
        return count($user->two_factor_recovery_codes ?? []);
    }

    /** QR code for the authenticator app to scan (inline SVG). */
    public function qrCode(User $user, string $secret): HtmlString
    {
        $uri = Totp::provisioningUri($secret, (string) $user->signInName(), config('app.name')); // email, or the mobile number of a phone-only account

        return new HtmlString((string) QrCode::format('svg')->size(200)->margin(1)->generate($uri));
    }

    private function hashRecoveryCode(string $code): string
    {
        return hash('sha256', Str::lower((string) preg_replace('/\s+/', '', $code)));
    }
}
