<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'tax_deduction',
        'status',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'dearness_allowance' => 'decimal:2',
        'hra_allowance' => 'decimal:2',
        'other_allowance' => 'decimal:2',
        'pf_deduction' => 'decimal:2',
        'cit_deduction' => 'decimal:2',
        'tax_deduction' => 'decimal:2',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }

    public function grossSalary(): float
    {
        return (float) ($this->basic_salary + $this->dearness_allowance + $this->hra_allowance + $this->other_allowance);
    }

    public function totalDeduction(): float
    {
        return (float) ($this->pf_deduction + $this->cit_deduction + $this->tax_deduction);
    }

    public function netSalary(): float
    {
        return $this->grossSalary() - $this->totalDeduction();
    }
}
