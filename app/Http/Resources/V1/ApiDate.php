<?php

namespace App\Http\Resources\V1;

use App\Support\NepaliDate;
use DateTimeInterface;

/**
 * Every date in the API: ISO 8601 for machines, plus ready-to-show AD and BS strings so apps
 * never convert to Bikram Sambat themselves. "display" follows the school's AD/BS setting.
 */
class ApiDate
{
    public static function make(?DateTimeInterface $date, bool $withTime = false): ?array
    {
        if (! $date) {
            return null;
        }

        return [
            'iso' => $withTime ? $date->format(DATE_ATOM) : $date->format('Y-m-d'),
            'ad' => $date->format('j M Y'),
            'bs' => NepaliDate::bs($date),
            'bs_ne' => NepaliDate::bs($date, 'j F Y', 'np'),
            'display' => NepaliDate::format($date, null, $withTime),
        ];
    }
}
