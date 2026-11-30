<?php

namespace App\Enums\Fees;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Cheque = 'cheque';
    case Qr = 'qr';
    case Esewa = 'esewa';
    case Khalti = 'khalti';

    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Cash'),
            self::Bank => __('Bank deposit voucher'),
            self::Cheque => __('Cheque'),
            self::Qr => __('QR / wallet (Fonepay)'),
            self::Esewa => 'eSewa',
            self::Khalti => 'Khalti',
        };
    }

    /** Short label for tables and receipts. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Bank => __('Bank deposit'),
            self::Qr => __('QR / wallet'),
            default => $this->label(),
        };
    }

    public function isOnline(): bool
    {
        return in_array($this, [self::Esewa, self::Khalti], true);
    }

    /** Money in the collector's hand: counted in the cash book and handed over. QR / wallet payments go straight to the school's account. */
    public function isCash(): bool
    {
        return $this === self::Cash;
    }

    /**
     * Methods an accountant may record at the counter (online ones come only from verified gateways).
     * Bank deposits, cheques and QR / wallet (Fonepay and similar) receipts taken by non-admins can wait for an admin's
     * approval, as fee settings say (FeeSettings::requiresApproval).
     *
     * @return array<string, string>
     */
    public static function counterOptions(): array
    {
        return collect([self::Cash, self::Qr, self::Bank, self::Cheque])
            ->mapWithKeys(fn (self $method) => [$method->value => $method->label()])->all();
    }

    /** Ways a refund of advance can be paid back. @return array<string, string> */
    public static function refundOptions(): array
    {
        return collect([self::Cash, self::Bank, self::Cheque, self::Qr])
            ->mapWithKeys(fn (self $method) => [$method->value => $method->shortLabel()])->all();
    }
}
