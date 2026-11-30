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
 * unallocated: the part received above the dues at the time (kept as the student's advance, see FeeCreditEntry).
 * request_id: the app's UUID for a receipt taken on the phone, so a retry returns this receipt instead of a second one.
 */
class FeePayment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'student_id', 'fee_online_payment_id', 'fiscal_year', 'sequence', 'receipt_no',
        'amount', 'fine', 'unallocated', 'tendered', 'method', 'reference', 'paid_on', 'received_by', 'request_id', 'approval', 'is_test',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class, 'paid_on' => 'date', 'cancelled_at' => 'datetime',
            'amount' => 'integer', 'fine' => 'integer', 'unallocated' => 'integer', 'tendered' => 'integer', 'sequence' => 'integer',
            'approved_at' => 'datetime', 'is_test' => 'boolean',
        ];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class);
    }

    /** Movements of the advance this receipt created (kept, applied, refunded). */
    public function creditEntries(): HasMany
    {
        return $this->hasMany(FeeCreditEntry::class)->orderBy('id');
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

    /** Valid and approved: applied to invoices. Includes TEST (sandbox gateway) receipts, so lists can show them marked. */
    public function scopeSettled(Builder $query): Builder
    {
        return $query->where('status', 'valid')->where('approval', 'approved');
    }

    /** Real money: valid, approved and not a TEST (sandbox gateway) receipt. Every collection total uses this. */
    public function scopeCounted(Builder $query): Builder
    {
        return $query->settled()->where('is_test', false);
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

    /** Paid through a gateway's sandbox: no real money was received. */
    public function isTest(): bool
    {
        return (bool) $this->is_test;
    }

    /** Money received above the dues it could be applied to, kept as the student's advance. */
    public function hasExcess(): bool
    {
        return $this->unallocated > 0;
    }
}
