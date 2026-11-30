<?php

namespace App\Enums\Fees;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => __('Unpaid'),
            self::Partial => __('Part paid'),
            self::Paid => __('Paid'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Unpaid => 'bg-red-50 text-red-800',
            self::Partial => 'bg-amber-50 text-amber-800',
            self::Paid => 'bg-emerald-50 text-emerald-800',
        };
    }
}
