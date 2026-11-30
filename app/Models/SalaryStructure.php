<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A staff member's standing monthly pay: basic, allowances, PF/CIT, SSF opt-in, tax assessment and the bank
 * account salary is paid into. SSF and TDS amounts are worked out when payroll runs (PayslipCalculator).
 */
class SalaryStructure extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_id',
        'basic_salary',
        'dearness_allowance',
        'hra_allowance',
        'other_allowance',
        'pf_deduction',
        'cit_deduction',
        'ssf_enrolled',
        'tax_assessment',
        'bank_name',
        'bank_account_no',
        'status',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'dearness_allowance' => 'decimal:2',
        'hra_allowance' => 'decimal:2',
        'other_allowance' => 'decimal:2',
        'pf_deduction' => 'decimal:2',
        'cit_deduction' => 'decimal:2',
        'ssf_enrolled' => 'boolean',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }
}
