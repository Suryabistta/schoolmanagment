<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
    case Leave = 'leave';

    public function label(): string
    {
        return match ($this) {
            self::Present => __('Present'),
            self::Absent => __('Absent'),
            self::Late => __('Late'),
            self::Leave => __('Leave'),
        };
    }

    /** One/two-letter code used in the register grid and CSV. */
    public function code(): string
    {
        return match ($this) {
            self::Present => 'P',
            self::Absent => 'A',
            self::Late => 'L',
            self::Leave => 'LV',
        };
    }

    /** Late counts as attended. */
    public function attended(): bool
    {
        return $this === self::Present || $this === self::Late;
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-50 text-emerald-800',
            self::Absent => 'bg-red-50 text-red-800',
            self::Late => 'bg-amber-50 text-amber-800',
            self::Leave => 'bg-sky-50 text-sky-800',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
