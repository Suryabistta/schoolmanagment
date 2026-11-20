<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Cheap, privacy-friendly bot protection for public forms (no third-party captcha):
 *  - a honeypot field humans never see or fill;
 *  - a signed "form shown at" time: too fast (< 3 s) or too old (> 2 h) is rejected.
 * Used together with the "public-forms" rate limiter.
 */
final class SpamGuard
{
    public const HONEYPOT = 'website';

    public const STARTED = '_form_started';

    public static function token(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    public static function isHoneypotFilled(Request $request): bool
    {
        return filled($request->input(self::HONEYPOT));
    }

    /** @return string|null error message, or null when the timing looks human */
    public static function timingError(Request $request): ?string
    {
        try {
            $started = (int) Crypt::decryptString((string) $request->input(self::STARTED));
        } catch (Throwable) {
            return 'Your form expired. Please check your details and send it again.';
        }

        $elapsed = now()->timestamp - $started;

        return match (true) {
            $elapsed < 3 => 'That was very quick. Please check your details and send the form again.',
            $elapsed > 7200 => 'Your form expired. Please check your details and send it again.',
            default => null,
        };
    }
}
