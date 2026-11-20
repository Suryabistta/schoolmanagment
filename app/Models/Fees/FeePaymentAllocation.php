<?php

namespace App\Models\Fees;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The part of a receipt applied to one invoice (amount includes the fine part). */
class FeePaymentAllocation extends Model
{
    use BelongsToSchool;

    protected $fillable = ['fee_payment_id', 'fee_invoice_id', 'amount', 'fine'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'fine' => 'integer'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }
}
