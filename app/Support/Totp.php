<?php

namespace App\Support;

/**
 * Time-based one-time passwords (RFC 6238), the 6-digit codes shown by Google Authenticator,
 * Microsoft Authenticator, Authy and similar apps: HMAC-SHA1 over 30-second time steps.
 * Secrets are 160-bit and base32-encoded (RFC 4648), the format those apps scan from a QR code.
 */
final class Totp
{
    public const DIGITS = 6;

    public const PERIOD = 30;

    /** Codes from one step before and after are accepted too: phone clocks drift and people type slowly. */
    public const WINDOW = 1;

    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function timeStep(?int $timestamp = null): int
    {
        return intdiv($timestamp ?? now()->getTimestamp(), self::PERIOD);
    }

    /** The code for one time step (RFC 4226 HOTP with the step as the counter). */
    public static function code(string $secret, int $timeStep, int $digits = self::DIGITS): string
    {
        $hash = hash_hmac('sha1', pack('J', $timeStep), self::base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($binary % 10 ** $digits), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * The time step a typed code belongs to (now ± WINDOW), or null if it does not match.
     * Steps at or before $usedStep are refused, so each code signs in only once.
     */
    public static function verify(string $secret, string $code, ?int $usedStep = null, ?int $timestamp = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (strlen($code) !== self::DIGITS || ! ctype_digit($code)) {
            return null;
        }

        $now = self::timeStep($timestamp);
        foreach (range($now - self::WINDOW, $now + self::WINDOW) as $step) {
            if (($usedStep === null || $step > $usedStep) && hash_equals(self::code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /** What the authenticator app scans: otpauth://totp/Issuer:account?secret=…&issuer=… */
    public static function provisioningUri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer).':'.rawurlencode($account).'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITS,
            'period' => self::PERIOD,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $encoded .= self::BASE32[bindec(str_pad($chunk, 5, '0'))];
        }

        return $encoded;
    }

    /** Lenient about case, spaces and "=" padding (people type the key from the screen). */
    public static function base32Decode(string $encoded): string
    {
        $encoded = rtrim(strtoupper((string) preg_replace('/\s+/', '', $encoded)), '=');

        $bits = '';
        foreach (str_split($encoded) as $char) {
            $value = strpos(self::BASE32, $char);
            if ($value === false) {
                return '';
            }
            $bits .= str_pad(decbin($value), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $bytes .= chr(bindec($byte));
            }
        }

        return $bytes;
    }
}
