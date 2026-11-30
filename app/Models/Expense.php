<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An expense voucher in decimal rupees. Vouchers are never deleted: a mistaken one is voided with a reason,
 * stays visible in the list and leaves every total (scope counted()).
 */
class Expense extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'voucher_no',
        'date',
        'expense_category_id',
        'amount',
        'payment_mode',
        'paid_to',
        'receipt_path',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'expense_category_id' => 'integer',
        'amount' => 'decimal:2',
        'voided_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Vouchers that count towards totals: everything not voided. */
    public function scopeCounted(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }
}
