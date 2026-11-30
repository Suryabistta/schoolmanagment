<?php

namespace App\Services\Payroll;

use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Services\Fees\Money;
use App\Services\SettingsService;

/**
 * Works out every line of a monthly payslip: SSF on the basic salary for enrolled staff and TDS from
 * the tax slabs on the annualised taxable income (docs/12-PAYROLL-AND-EXPENSES.md).
 * Sums are done in integer paisa; results are decimal-rupee strings ("1234.50") for the payrolls table.
 */
class PayslipCalculator
{
    public const EMPLOYEE_SSF_SETTING = 'payroll_ssf_employee_percent';

    public const EMPLOYER_SSF_SETTING = 'payroll_ssf_employer_percent';

    /** Editable allowance lines, in payslip order. */
    public const ALLOWANCES = ['dearness_allowance', 'hra_allowance', 'other_allowance'];

    /** Editable deduction lines (SSF and TDS are worked out), in payslip order. */
    public const DEDUCTIONS = ['pf_deduction', 'cit_deduction', 'other_deduction'];

    public function __construct(private SettingsService $settings) {}

    /**
     * The school's SSF rates in percent of the basic salary (Payroll -> Settings, defaults in config/payroll.php).
     *
     * @return array{employee: float, employer: float}
     */
    public function ssfRates(): array
    {
        return [
            'employee' => (float) $this->settings->get(self::EMPLOYEE_SSF_SETTING, config('payroll.ssf.employee_percent')),
            'employer' => (float) $this->settings->get(self::EMPLOYER_SSF_SETTING, config('payroll.ssf.employer_percent')),
        ];
    }

    /**
     * A new payslip from a salary structure: SSF at the school's current rates, TDS from the slabs.
     *
     * @return array<string, string|bool|null>
     */
    public function fromStructure(SalaryStructure $structure): array
    {
        $basic = self::paisa($structure->basic_salary);
        $rates = $this->ssfRates();
        $enrolled = (bool) $structure->ssf_enrolled;

        return $this->calculate(
            amounts: [...$structure->only(['basic_salary', ...self::ALLOWANCES, 'pf_deduction', 'cit_deduction']), 'other_deduction' => 0],
            ssfEnrolled: $enrolled,
            assessment: $structure->tax_assessment ?? 'single',
            ssfEmployee: $enrolled ? (int) round($basic * $rates['employee'] / 100) : 0,
            ssfEmployer: $enrolled ? (int) round($basic * $rates['employer'] / 100) : 0,
        );
    }

    /**
     * An edited payslip: SSF stays as generated (it depends only on the basic salary), TDS is worked out again.
     *
     * @param  array<string, mixed>  $lines  allowance and deduction lines (ALLOWANCES, DEDUCTIONS)
     * @param  array{amount: mixed, reason: string}|null  $tdsOverride
     * @return array<string, string|bool|null>
     */
    public function recalculate(Payroll $payroll, array $lines, ?array $tdsOverride = null): array
    {
        return $this->calculate(
            amounts: ['basic_salary' => $payroll->basic_salary, ...$lines],
            ssfEnrolled: (bool) $payroll->ssf_enrolled,
            assessment: $payroll->tax_assessment ?? 'single',
            ssfEmployee: self::paisa($payroll->ssf_employee),
            ssfEmployer: self::paisa($payroll->ssf_employer),
            tdsOverride: $tdsOverride,
        );
    }

    /**
     * @param  array<string, mixed>  $amounts  basic_salary plus the ALLOWANCES and DEDUCTIONS lines, in rupees
     * @param  array{amount: mixed, reason: string}|null  $tdsOverride  replaces the computed TDS
     * @return array<string, string|bool|null>
     */
    public function calculate(array $amounts, bool $ssfEnrolled, string $assessment, int $ssfEmployee, int $ssfEmployer, ?array $tdsOverride = null): array
    {
        $lines = [];
        foreach (['basic_salary', ...self::ALLOWANCES, ...self::DEDUCTIONS] as $line) {
            $lines[$line] = self::paisa($amounts[$line] ?? 0);
        }

        $allowances = array_sum(array_intersect_key($lines, array_flip(self::ALLOWANCES)));
        $gross = $lines['basic_salary'] + $allowances;
        $tdsComputed = $this->monthlyTds($gross, $lines['pf_deduction'] + $lines['cit_deduction'], $ssfEmployee, $ssfEmployer, $assessment, $ssfEnrolled);
        $tds = $tdsOverride === null ? $tdsComputed : self::paisa($tdsOverride['amount']);
        $deductions = array_sum(array_intersect_key($lines, array_flip(self::DEDUCTIONS))) + $ssfEmployee + $tds;

        return [
            ...array_map(fn (int $paisa) => Money::decimal($paisa), $lines),
            'ssf_enrolled' => $ssfEnrolled,
            'ssf_employee' => Money::decimal($ssfEmployee),
            'ssf_employer' => Money::decimal($ssfEmployer),
            'tax_assessment' => $assessment,
            'tds_computed' => Money::decimal($tdsComputed),
            'tds' => Money::decimal($tds),
            'tds_override_reason' => $tdsOverride['reason'] ?? null,
            'total_allowance' => Money::decimal($allowances),
            'total_deduction' => Money::decimal($deductions),
            'net_salary' => Money::decimal(max(0, $gross - $deductions)),
        ];
    }

    /**
     * Monthly TDS: the annual tax on twelve months of this month's taxable income, divided by twelve.
     * The employer's SSF contribution counts as the employee's income; retirement contributions
     * (SSF both shares, PF, CIT) are then deducted up to the limits in config/payroll.php.
     */
    public function monthlyTds(int $monthlyGross, int $otherRetirementContributions, int $ssfEmployee, int $ssfEmployer, string $assessment, bool $ssfEnrolled): int
    {
        $assessableIncome = 12 * ($monthlyGross + $ssfEmployer);
        $retirementDeduction = min(
            12 * ($ssfEmployee + $ssfEmployer + $otherRetirementContributions),
            intdiv($assessableIncome, max(1, (int) config('payroll.tds.retirement_deduction.income_divisor', 3))),
            (int) config('payroll.tds.retirement_deduction.max_amount', 500000) * 100,
        );

        $annualTax = IncomeTax::fromConfig()->annual($assessableIncome - $retirementDeduction, $assessment, $ssfEnrolled);

        return (int) round($annualTax / 12);
    }

    /** A decimal-rupee amount (model cast "8000.50", validated input "750.5", a float or null) as integer paisa. */
    public static function paisa(mixed $rupees): int
    {
        return Money::parse(is_float($rupees) ? number_format($rupees, 2, '.', '') : (string) ($rupees ?? '0')) ?? 0;
    }
}
