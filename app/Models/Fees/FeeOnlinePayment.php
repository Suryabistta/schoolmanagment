<?php

namespace App\Models\Fees;

use App\Models\Student;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One attempt to pay an invoice through eSewa or Khalti. Only server-side verification completes it. */
class FeeOnlinePayment extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'gateway', 'mode', 'transaction_uuid', 'gateway_ref', 'gateway_txn', 'amount', 'fine', 'status', 'response', 'verified_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'fine' => 'integer', 'response' => 'array', 'verified_at' => 'datetime'];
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
