<?php

namespace App\Models;

use App\Services\Fees\Money;
use App\Services\Payroll\PayslipCalculator;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One staff member's payslip for one BS month. Every line is stored on the payslip (worked out by
 * App\Services\Payroll\PayslipCalculator), so later salary structure changes never alter it.
 * Paid payslips are locked; unpaid ones can be edited or regenerated.
 */
class Payroll extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_id',
        'year_bs',
        'month_bs',
        'basic_salary',
        'dearness_allowance',
        'hra_allowance',
        'other_allowance',
        'pf_deduction',
        'cit_deduction',
        'other_deduction',
        'ssf_enrolled',
        'ssf_employee',
        'ssf_employer',
        'tax_assessment',
        'tds_computed',
        'tds',
        'tds_override_reason',
        'total_allowance',
        'total_deduction',
        'net_salary',
        'payment_mode',
        'payment_status',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'year_bs' => 'integer',
        'month_bs' => 'integer',
        'basic_salary' => 'decimal:2',
        'dearness_allowance' => 'decimal:2',
        'hra_allowance' => 'decimal:2',
        'other_allowance' => 'decimal:2',
        'pf_deduction' => 'decimal:2',
        'cit_deduction' => 'decimal:2',
        'other_deduction' => 'decimal:2',
        'ssf_enrolled' => 'boolean',
        'ssf_employee' => 'decimal:2',
        'ssf_employer' => 'decimal:2',
        'tds_computed' => 'decimal:2',
        'tds' => 'decimal:2',
        'total_allowance' => 'decimal:2',
        'total_deduction' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'paid_at' => 'date',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }

    /** The staff member's current salary structure (bank details for the bank sheet). */
    public function salaryStructure(): HasOne
    {
        return $this->hasOne(SalaryStructure::class, 'staff_id', 'staff_id');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    /** True when someone replaced the computed TDS (the reason is kept on the payslip and in the audit log). */
    public function tdsOverridden(): bool
    {
        return $this->tds_override_reason !== null;
    }

    /** Employee plus employer SSF contribution, as a decimal-rupee string. */
    public function ssfTotal(): string
    {
        return Money::decimal(PayslipCalculator::paisa($this->ssf_employee) + PayslipCalculator::paisa($this->ssf_employer));
    }

    /** Basic salary plus allowances, as a decimal-rupee string. */
    public function grossSalary(): string
    {
        return Money::decimal(PayslipCalculator::paisa($this->basic_salary) + PayslipCalculator::paisa($this->total_allowance));
    }
}
