<?php

namespace App\Enums\Fees;

/** Monthly: the bill the generator makes for a BS month. Charge: a one-off charge (exam form, uniform, tour, fine). */
enum InvoiceKind: string
{
    case Monthly = 'monthly';
    case Charge = 'charge';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly bill',
            self::Charge => 'One-off charge',
        };
    }
}
