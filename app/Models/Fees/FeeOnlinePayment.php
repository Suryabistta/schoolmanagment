<?php

namespace App\Models\Fees;

use App\Models\Student;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One attempt to pay a student's dues through eSewa or Khalti. Only server-side verification completes it.
 * Status: pending (not confirmed yet, re-checked by fees:reconcile-online) | completed (receipt issued, final)
 * | failed (gateway said it did not happen) | review (gateway confirmed a different amount: an admin must look).
 */
class FeeOnlinePayment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'gateway', 'mode', 'transaction_uuid', 'gateway_ref', 'gateway_txn', 'amount', 'fine', 'status', 'status_note', 'response', 'verified_at', 'checked_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'fine' => 'integer', 'response' => 'array', 'verified_at' => 'datetime', 'checked_at' => 'datetime'];
    }

    /** Made against the gateway's sandbox: no real money moves. */
    public function isTest(): bool
    {
        return $this->mode === 'sandbox';
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function payment(): HasOne
    {
        return $this->hasOne(FeePayment::class);
    }
}
