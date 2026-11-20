<?php

namespace App\Enums\Fees;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Cheque = 'cheque';
    case Esewa = 'esewa';
    case Khalti = 'khalti';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Bank => 'Bank deposit voucher',
            self::Cheque => 'Cheque',
            self::Esewa => 'eSewa',
            self::Khalti => 'Khalti',
        };
    }

    public function isOnline(): bool
    {
        return in_array($this, [self::Esewa, self::Khalti], true);
    }

    /** Methods an accountant may record at the counter (online ones come only from verified gateways). @return array<string, string> */
    public static function counterOptions(): array
    {
        return [self::Cash->value => self::Cash->label(), self::Bank->value => self::Bank->label(), self::Cheque->value => self::Cheque->label()];
    }
}
