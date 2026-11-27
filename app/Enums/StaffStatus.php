<?php

namespace App\Enums;

enum StaffStatus: string
{
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Left = 'left';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::OnLeave => __('On leave'),
            self::Left => __('Left'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-800',
            self::OnLeave => 'bg-amber-50 text-amber-800',
            self::Left => 'bg-slate-100 text-slate-700',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
