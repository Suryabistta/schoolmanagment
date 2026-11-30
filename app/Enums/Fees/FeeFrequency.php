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
            self::Monthly => __('Monthly'),
            self::Annual => __('Annual'),
            self::OneTime => __('One-time'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
