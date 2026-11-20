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
