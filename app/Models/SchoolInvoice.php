<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A platform invoice to a school (not school-scoped: platform data, see App\Services\Platform\SchoolBilling). */
class SchoolInvoice extends Model
{
    public const METHODS = ['bank' => 'Bank transfer', 'esewa' => 'eSewa', 'khalti' => 'Khalti', 'cash' => 'Cash', 'cheque' => 'Cheque'];

    protected $fillable = ['school_id', 'plan_id', 'invoice_no', 'description', 'period_start', 'period_end', 'amount', 'status', 'issued_on', 'due_on', 'paid_on', 'payment_method', 'reference', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'issued_on' => 'date', 'due_on' => 'date', 'paid_on' => 'date', 'amount' => 'integer'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class)->withTrashed();
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('status', 'unpaid');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_on->lt(today());
    }
}
