<?php

namespace App\Services\Fees;

/** NPR helpers. Amounts are integer paisa (1 rupee = 100 paisa); floats are never used for money. */
final class Money
{
    /** 12345600 → "रु 1,23,456.00" (Nepali lakh/crore grouping). */
    public static function format(int $paisa, bool $symbol = true): string
    {
        $sign = $paisa < 0 ? '-' : '';
        $paisa = abs($paisa);
        $rupees = (string) intdiv($paisa, 100);
        $fraction = str_pad((string) ($paisa % 100), 2, '0', STR_PAD_LEFT);

        if (strlen($rupees) > 3) {
            $last3 = substr($rupees, -3);
            $rest = substr($rupees, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $rupees = $rest.','.$last3;
        }

        return ($symbol ? 'रु ' : '').$sign.$rupees.'.'.$fraction;
    }

    /** Whole rupees for headline figures (dashboard tiles): 31360050 → "रु 3,13,601" (rounded to the nearest rupee). */
    public static function whole(int $paisa, bool $symbol = true): string
    {
        return substr(self::format((int) round($paisa / 100) * 100, $symbol), 0, -3);
    }

    /**
     * Same display as format() for modules that store decimal rupees (payroll, expenses, hostel,
     * transport, library): "125000.5" → "रु 1,25,000.50". Views must not add their own "Rs " prefix.
     */
    public static function rupees(int|float|string|null $rupees, bool $symbol = true): string
    {
        $value = is_float($value = $rupees ?? 0) ? number_format($value, 2, '.', '') : trim((string) $value);
        $negative = str_starts_with($value, '-');
        $paisa = self::parse(ltrim($value, '-')) ?? 0;

        return self::format($negative ? -$paisa : $paisa, $symbol);
    }

    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    /**
     * Amount in words for receipts, in Nepali numbering (thousand, lakh, crore):
     * 12345650 → "Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Fifty Paisa Only".
     */
    public static function inWords(int $paisa): string
    {
        $paisa = abs($paisa);
        $rupees = intdiv($paisa, 100);
        $fraction = $paisa % 100;

        if ($rupees === 0 && $fraction > 0) {
            return self::words($fraction).' Paisa Only';
        }

        $text = 'Rupees '.($rupees === 0 ? 'Zero' : self::words($rupees));
        if ($fraction > 0) {
            $text .= ' and '.self::words($fraction).' Paisa';
        }

        return $text.' Only';
    }

    /** A positive whole number in words: crores (any size), then lakhs, thousands and hundreds below 100 each. */
    private static function words(int $number): string
    {
        $parts = [];
        if ($number >= 10000000) {
            $parts[] = self::words(intdiv($number, 10000000)).' Crore';
            $number %= 10000000;
        }
        foreach ([100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $unit => $name) {
            if ($number >= $unit) {
                $parts[] = self::belowHundred(intdiv($number, $unit)).' '.$name;
                $number %= $unit;
            }
        }
        if ($number > 0) {
            $parts[] = self::belowHundred($number);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        return self::TENS[intdiv($number, 10)].($number % 10 ? '-'.self::ONES[$number % 10] : '');
    }

    /** Plain decimal rupees for gateways and CSV, e.g. 12345650 → "123456.50". */
    public static function decimal(int $paisa): string
    {
        return intdiv($paisa, 100).'.'.str_pad((string) ($paisa % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "1,234.5" / "1234.50" → 123450 paisa; null if not a valid non-negative amount. */
    public static function parse(mixed $rupees): ?int
    {
        $value = str_replace([',', ' '], '', trim((string) $rupees));
        if (! preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/', $value, $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /** Rupee amount sent by a gateway ("100", "100.0", 100.5) → paisa, without float rounding surprises. */
    public static function fromGateway(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value * 100;
        }
        $value = is_float($value) ? number_format($value, 2, '.', '') : (string) $value;

        return self::parse($value);
    }
}
