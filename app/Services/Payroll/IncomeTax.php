<?php

namespace App\Services\Payroll;

/**
 * Nepal income tax on a year's employment income, from the slab tables in config/payroll.php.
 * Amounts are integer paisa. The slabs must be checked every fiscal year (see that file).
 */
final class IncomeTax
{
    /** Tax assessment of an individual: on their own, or jointly as a married couple. */
    public const ASSESSMENTS = ['single', 'couple'];

    /**
     * @param  array<string, list<array{upto: ?int, rate: int|float, social_security?: bool}>>  $slabs  per assessment, "upto" in whole rupees
     */
    public function __construct(private array $slabs) {}

    public static function fromConfig(): self
    {
        return new self((array) config('payroll.tds.slabs'));
    }

    /**
     * Tax for a year on taxable income. SSF contributors do not pay the 1% social security tax slab.
     */
    public function annual(int $taxablePaisa, string $assessment, bool $ssfContributor): int
    {
        $tax = 0;
        $lower = 0;

        foreach ($this->slabs[$assessment] ?? $this->slabs['single'] as $slab) {
            if ($taxablePaisa <= $lower) {
                break;
            }

            $upper = $slab['upto'] === null ? $taxablePaisa : $slab['upto'] * 100;
            $incomeInSlab = min($taxablePaisa, $upper) - $lower;

            if (! ($ssfContributor && ($slab['social_security'] ?? false))) {
                $tax += (int) round($incomeInSlab * $slab['rate'] / 100);
            }

            $lower = $upper;
        }

        return $tax;
    }
}
