<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_id',
        'year_bs',
        'month_bs',
        'basic_salary',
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
        'total_allowance' => 'decimal:2',
        'total_deduction' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'paid_at' => 'date',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_id');
    }
}
