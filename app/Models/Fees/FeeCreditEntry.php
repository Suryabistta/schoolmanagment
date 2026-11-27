<?php

namespace App\Models\Fees;

use App\Enums\Fees\CreditEntryType;
use App\Enums\Fees\PaymentMethod;
use App\Models\Student;
use App\Models\User;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One movement in a student's advance (credit) ledger. amount is signed paisa: + kept from a receipt,
 * - applied to an invoice, refunded, or taken back when the receipt is cancelled. Every entry names the
 * receipt the money came from. Written only by PaymentService; the balance is the sum of amounts.
 */
class FeeCreditEntry extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_id', 'fee_payment_id', 'fee_invoice_id', 'type', 'amount', 'method', 'reference', 'note', 'entry_on', 'created_by'];

    protected function casts(): array
    {
        return ['type' => CreditEntryType::class, 'method' => PaymentMethod::class, 'amount' => 'integer', 'entry_on' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** A student's advance held now, in paisa. */
    public static function balanceFor(int $studentId): int
    {
        return (int) self::where('student_id', $studentId)->sum('amount');
    }

    /**
     * Students holding an advance, with their balance as "balance".
     *
     * @param  Builder<FeeCreditEntry>  $query
     */
    public function scopeBalances(Builder $query): Builder
    {
        return $query->selectRaw('student_id, sum(amount) as balance')->groupBy('student_id')->havingRaw('sum(amount) > 0');
    }
}
