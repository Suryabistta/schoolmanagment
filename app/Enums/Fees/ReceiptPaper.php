<?php

namespace App\Enums\Fees;

/** Paper a receipt is printed on: the school's default in fee settings, or a collector's own choice (users.receipt_paper). */
enum ReceiptPaper: string
{
    case A5 = 'a5';
    case A4 = 'a4';
    case Thermal = 'thermal';

    public function label(): string
    {
        return match ($this) {
            self::A5 => __('A5 (half page)'),
            self::A4 => __('A4: office and student copy'),
            self::Thermal => __('80 mm thermal roll'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $paper) => [$paper->value => $paper->label()])->all();
    }
}
