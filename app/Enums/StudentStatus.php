<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Left = 'left';
    case Graduated = 'graduated';
    case Transferred = 'transferred';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-800',
            self::Graduated => 'bg-blue-50 text-blue-800',
            self::Left, self::Transferred => 'bg-slate-100 text-slate-700',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
