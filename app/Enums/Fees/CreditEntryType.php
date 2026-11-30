<?php

namespace App\Enums\Fees;

/** A movement in a student's advance: kept from a receipt (+), applied to an invoice, refunded, or taken back by cancelling the receipt (-). */
enum CreditEntryType: string
{
    case Advance = 'advance';
    case Applied = 'applied';
    case Refund = 'refund';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Advance => __('Kept as advance'),
            self::Applied => __('Applied to dues'),
            self::Refund => __('Refunded'),
            self::Cancelled => __('Receipt cancelled'),
        };
    }
}
