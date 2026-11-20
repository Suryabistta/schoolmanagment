<?php

namespace App\Models\Fees;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeInvoiceItem extends Model
{
    use BelongsToSchool;

    protected $fillable = ['fee_invoice_id', 'fee_head_id', 'description', 'amount', 'discount'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'discount' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function net(): int
    {
        return $this->amount - $this->discount;
    }
}
