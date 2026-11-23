<?php

namespace App\Support;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Presentation-layer date formatting. Dates are always stored in AD (Gregorian);
 * Bikram Sambat is derived here with a conversion library, never calculated by hand.
 */
final class NepaliDate
{
    /**
     * @param  'both'|'ad'|'bs'|null  $mode  defaults to the "date_display" site setting
     */
    public static function format(?DateTimeInterface $date, ?string $mode = null, bool $withTime = false): string
    {
        if (! $date) {
            return '';
        }

        $date = Carbon::instance($date);
        $mode ??= current_school() ? setting('date_display', 'both') : 'both';

        // The public site in Nepali: Devanagari BS date and Nepali month/time names for AD.
        if (app()->getLocale() === 'ne') {
            $time = $withTime ? ', '.$date->copy()->locale('ne')->translatedFormat('g:i A') : '';
            $ad = $date->copy()->locale('ne')->translatedFormat('j M Y').$time;
            $bs = self::bs($date, locale: 'np');

            return match (true) {
                $bs === null, $mode === 'ad' => $ad,
                $mode === 'bs' => $bs.' वि.सं.'.$time,
                // Nepali readers think in BS: BS first, AD in brackets.
                default => "{$bs} वि.सं.{$time} (".$date->copy()->locale('ne')->translatedFormat('j M Y').')',
            };
        }

        $ad = $date->format('j M Y').($withTime ? ', '.$date->format('g:i A') : '');
        $bs = self::bs($date);

        return match (true) {
            $bs === null, $mode === 'ad' => $ad,
            $mode === 'bs' => $bs.' BS'.($withTime ? ', '.$date->format('g:i A') : ''),
            default => "{$ad} ({$bs} BS)",
        };
    }

    /** e.g. "3 Mangsir 2083" (locale 'np' gives Devanagari); null if the date is outside the library's supported range. */
    public static function bs(DateTimeInterface $date, string $format = 'j F Y', string $locale = 'en'): ?string
    {
        try {
            return LaravelNepaliDate::from($date->format('Y-m-d'))->toNepaliDate(format: $format, locale: $locale);
        } catch (Throwable) {
            return null;
        }
    }

    /** Convert a BS date "YYYY-MM-DD" (e.g. 2083-01-01) to AD; null if it is not a valid BS date. */
    public static function toAd(string $bs): ?Carbon
    {
        if (! preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim($bs))) {
            return null;
        }

        try {
            return Carbon::parse(LaravelNepaliDate::from(trim($bs), 'Y-m-d', 'np', true)->toEnglishDate('Y-m-d'))->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
