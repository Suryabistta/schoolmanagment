<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nepali phone numbers:
 *  - mobile: 10 digits starting 96/97/98 (NTC, Ncell, Smart), e.g. 9841234567
 *  - landline: area code with leading 0 + subscriber number, 9–10 digits, e.g. 01-5550000, 061-523456
 * Spaces, dashes, brackets and a +977 / 977 prefix are allowed.
 */
class NepalPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (self::normalize((string) $value) === null) {
            $fail(__('Enter a Nepali mobile (e.g. 9841234567) or landline number (e.g. 01-5550000).'));
        }
    }

    /** Digits only, without country code; null if not a valid Nepali number. */
    public static function normalize(string $value): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', trim($value));
        $digits = preg_replace('/^(\+977|00977|977)(?=\d{8,10}$)/', '', $digits);

        return match (true) {
            (bool) preg_match('/^9[678]\d{8}$/', $digits) => $digits,
            (bool) preg_match('/^0\d{8,9}$/', $digits) => $digits,
            (bool) preg_match('/^[1-9]\d{7,8}$/', $digits) && ! str_starts_with($digits, '9') => '0'.$digits, // landline typed without the leading 0
            default => null,
        };
    }
}
