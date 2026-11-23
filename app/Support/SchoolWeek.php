<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * The school's working week. Most Nepali schools close on Saturday only; some also close on
 * Sunday or another day, so the weekly days off are a per-school setting ("weekly_off_days",
 * Carbon day numbers: 0 = Sunday … 6 = Saturday, stored comma-separated).
 */
final class SchoolWeek
{
    public const DEFAULT_OFF_DAYS = [CarbonInterface::SATURDAY];

    public const DAY_NAMES = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

    /** @return list<int> */
    public static function offDays(): array
    {
        $raw = setting('weekly_off_days');
        if ($raw === null || $raw === '') {
            return self::DEFAULT_OFF_DAYS;
        }
        $days = array_values(array_unique(array_filter(
            array_map('intval', is_array($raw) ? $raw : explode(',', (string) $raw)),
            fn (int $d) => $d >= 0 && $d <= 6,
        )));
        sort($days);

        return $days === [] ? self::DEFAULT_OFF_DAYS : $days;
    }

    public static function isOff(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeek, self::offDays(), true);
    }

    /** Day name used as the "holiday" title for a weekly day off. */
    public static function offDayName(CarbonInterface $date): string
    {
        return self::DAY_NAMES[$date->dayOfWeek];
    }

    /** Comma-separated value for the settings store. */
    public static function encode(array $days): string
    {
        $days = array_values(array_unique(array_map('intval', $days)));
        sort($days);

        return implode(',', $days);
    }
}
