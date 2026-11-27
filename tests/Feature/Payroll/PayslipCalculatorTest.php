<?php

use App\Models\SalaryStructure;
use App\Models\StaffMember;
use App\Services\Payroll\PayslipCalculator;
use App\Services\SettingsService;

function calculatorStructure(array $attributes): SalaryStructure
{
    $staff = StaffMember::create(['name' => 'Kamala Thapa', 'status' => 'active']);

    return SalaryStructure::create(['staff_id' => $staff->id, 'status' => 'active', 'tax_assessment' => 'single', ...$attributes])->fresh();
}

it('works out SSF, TDS and net pay from a salary structure', function (array $structure, array $expected) {
    $lines = app(PayslipCalculator::class)->fromStructure(calculatorStructure($structure));

    expect(array_intersect_key($lines, $expected))->toBe($expected);
})->with([
    'not in SSF: 1% on 7,20,000 a year' => [
        ['basic_salary' => 50000, 'other_allowance' => 10000],
        ['ssf_employee' => '0.00', 'ssf_employer' => '0.00', 'tds' => '600.00', 'total_deduction' => '600.00', 'net_salary' => '59400.00'],
    ],
    'in SSF under 10 lakh: the 1% slab is waived' => [
        ['basic_salary' => 50000, 'other_allowance' => 10000, 'ssf_enrolled' => true],
        ['ssf_employee' => '5500.00', 'ssf_employer' => '10000.00', 'tds' => '0.00', 'total_deduction' => '5500.00', 'net_salary' => '54500.00'],
    ],
    // Income 12 × (1,20,000 + 20,000 school SSF) = 16,80,000 less 3,72,000 contributions = 13,08,000; 10% of 3,08,000 = 30,800 a year.
    'in SSF over 10 lakh' => [
        ['basic_salary' => 100000, 'dearness_allowance' => 20000, 'ssf_enrolled' => true],
        ['ssf_employee' => '11000.00', 'ssf_employer' => '20000.00', 'tds' => '2566.67', 'total_deduction' => '13566.67', 'net_salary' => '106433.33'],
    ],
    // Contributions of 7,44,000 a year are capped at 5,00,000: taxable 28,80,000 − 5,00,000 = 23,80,000 → 50,000 + 1,76,000 = 2,26,000 a year.
    'retirement deduction capped at 5 lakh' => [
        ['basic_salary' => 200000, 'ssf_enrolled' => true],
        ['ssf_employee' => '22000.00', 'ssf_employer' => '40000.00', 'tds' => '18833.33', 'net_salary' => '159166.67'],
    ],
    // PF and CIT are retirement contributions too: 12 × (40,000 − 4,000) = 4,32,000 at 1%.
    'PF and CIT reduce taxable income' => [
        ['basic_salary' => 40000, 'pf_deduction' => 3000, 'cit_deduction' => 1000],
        ['tds' => '360.00', 'total_deduction' => '4360.00', 'net_salary' => '35640.00'],
    ],
]);

it('uses the school\'s own SSF rates', function () {
    app(SettingsService::class)->set([PayslipCalculator::EMPLOYEE_SSF_SETTING => '10', PayslipCalculator::EMPLOYER_SSF_SETTING => '15']);

    $lines = app(PayslipCalculator::class)->fromStructure(calculatorStructure(['basic_salary' => 40000, 'ssf_enrolled' => true]));

    expect($lines)->ssf_employee->toBe('4000.00')->ssf_employer->toBe('6000.00');
});

it('uses the couple slabs for a couple assessment', function () {
    config(['payroll.tds.slabs.couple' => [['upto' => 1200000, 'rate' => 1, 'social_security' => true], ['upto' => null, 'rate' => 10]]]);

    $single = app(PayslipCalculator::class)->fromStructure(calculatorStructure(['basic_salary' => 100000]));
    $couple = app(PayslipCalculator::class)->fromStructure(calculatorStructure(['basic_salary' => 100000, 'tax_assessment' => 'couple']));

    // 12,00,000 a year: single 10,000 + 10% of 2,00,000 = 30,000; couple all at 1% = 12,000.
    expect($single['tds'])->toBe('2500.00')
        ->and($couple['tds'])->toBe('1000.00');
});
