<?php

namespace App\Services\Fees;

use App\Support\NepaliDate;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Bikram Sambat month and Nepali fiscal-year helpers (conversion is done by NepaliDate). */
final class BsCalendar
{
    public const MONTHS = [
        1 => 'Baisakh', 2 => 'Jestha', 3 => 'Asar', 4 => 'Shrawan', 5 => 'Bhadra', 6 => 'Asoj',
        7 => 'Kartik', 8 => 'Mangsir', 9 => 'Poush', 10 => 'Magh', 11 => 'Falgun', 12 => 'Chaitra',
    ];

    public const MONTHS_NE = [
        1 => 'बैशाख', 2 => 'जेठ', 3 => 'असार', 4 => 'साउन', 5 => 'भदौ', 6 => 'असोज',
        7 => 'कात्तिक', 8 => 'मंसिर', 9 => 'पुस', 10 => 'माघ', 11 => 'फागुन', 12 => 'चैत',
    ];

    /** Month name in the current language (Nepali on the Nepali public site; admin and API stay English). */
    public static function monthName(int $month, ?string $locale = null): string
    {
        $names = ($locale ?? app()->getLocale()) === 'ne' ? self::MONTHS_NE : self::MONTHS;

        return $names[$month] ?? (string) $month;
    }

    /** "Mangsir 2083" / "मंसिर २०८३" in the current language. */
    public static function monthLabel(int $year, int $month, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::monthName($month, $locale).' '.($locale === 'ne' ? self::digits((string) $year) : $year);
    }

    /** Western digits → Devanagari digits. */
    public static function digits(string $text): string
    {
        return strtr($text, ['0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९']);
    }

    /** @return array{0: int, 1: int, 2: int}|null [year, month, day] */
    public static function parts(DateTimeInterface $date): ?array
    {
        $bs = NepaliDate::bs($date, 'Y-m-d');
        if (! $bs || ! preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $bs, $m)) {
            return null;
        }

        return [(int) $m[1], (int) $m[2], (int) $m[3]];
    }

    public static function toAd(int $year, int $month, int $day): ?Carbon
    {
        return NepaliDate::toAd(sprintf('%04d-%02d-%02d', $year, $month, $day));
    }

    /**
     * First and last AD day of a BS month: Mangsir 2083 → 17 Nov 2026 to 15 Dec 2026.
     *
     * @return array{0: Carbon, 1: Carbon}|null null outside the supported calendar
     */
    public static function monthRange(int $year, int $month): ?array
    {
        $start = self::toAd($year, $month, 1);
        $next = $month === 12 ? self::toAd($year + 1, 1, 1) : self::toAd($year, $month + 1, 1);

        return $start && $next ? [$start, $next->copy()->subDay()] : null;
    }

    /** Nepal's fiscal year starts on 1 Shrawan: 15 Mangsir 2083 → "2083/84", 10 Asar 2083 → "2082/83". */
    public static function fiscalYear(DateTimeInterface $date): string
    {
        [$year, $month] = self::parts($date) ?? [(int) $date->format('Y') + 57, 1];
        $start = $month >= 4 ? $year : $year - 1;

        return $start.'/'.str_pad((string) (($start + 1) % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * First and last AD day of a fiscal year: "2083/84" → 1 Shrawan 2083 to the day before 1 Shrawan 2084.
     *
     * @return array{0: Carbon, 1: Carbon}|null null if the label is malformed or outside the supported calendar
     */
    public static function fiscalYearRange(string $fiscalYear): ?array
    {
        if (! preg_match('/^(\d{4})\/\d{2}$/', $fiscalYear, $m)) {
            return null;
        }
        $start = self::toAd((int) $m[1], 4, 1);
        $next = self::toAd((int) $m[1] + 1, 4, 1);

        return $start && $next ? [$start, $next->copy()->subDay()] : null;
    }

    /** @return list<string> the current fiscal year first, then the previous ones, e.g. ["2083/84", "2082/83", …] */
    public static function recentFiscalYears(int $count = 5, ?DateTimeInterface $date = null): array
    {
        $start = (int) substr(self::fiscalYear($date ?? today()), 0, 4);

        return array_map(fn (int $year) => $year.'/'.str_pad((string) (($year + 1) % 100), 2, '0', STR_PAD_LEFT), range($start, $start - $count + 1));
    }
}
