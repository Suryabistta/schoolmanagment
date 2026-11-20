<?php

namespace App\Enums\Fees;

enum FeeFrequency: string
{
    case Monthly = 'monthly';
    case Annual = 'annual';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Annual => 'Annual',
            self::OneTime => 'One-time',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
