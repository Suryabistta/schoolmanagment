<?php

namespace App\Models\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Models\Student;
use App\Models\User;
use App\Support\NepaliDate;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A receipt. Numbered sequentially per school per Nepali fiscal year (from 1 Shrawan).
 * Receipts are never deleted: a mistake is cancelled with a reason, keeping its number.
 */
class FeePayment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'student_id', 'fee_online_payment_id', 'fiscal_year', 'sequence', 'receipt_no',
        'amount', 'fine', 'tendered', 'method', 'reference', 'paid_on', 'received_by', 'approval',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class, 'paid_on' => 'date', 'cancelled_at' => 'datetime',
            'amount' => 'integer', 'fine' => 'integer', 'tendered' => 'integer', 'sequence' => 'integer', 'approved_at' => 'datetime',
        ];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', 'valid');
    }

    /** Valid and approved: the money counts towards invoices and reports. */
    public function scopeCounted(Builder $query): Builder
    {
        return $query->where('status', 'valid')->where('approval', 'approved');
    }

    /** Payment date in Bikram Sambat (Y-m-d), or null outside the supported calendar. */
    public function bsDate(): ?string
    {
        return $this->paid_on ? NepaliDate::bs($this->paid_on, 'Y-m-d') : null;
    }

    public function isPending(): bool
    {
        return $this->approval === 'pending';
    }

    public function change(): int
    {
        return $this->tendered ? max(0, $this->tendered - $this->amount) : 0;
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }
}
