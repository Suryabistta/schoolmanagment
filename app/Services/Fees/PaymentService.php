<?php

namespace App\Services\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Models\Fees\FeePaymentAllocation;
use App\Models\Fees\FeeReceiptCounter;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Fees\Gateways\VerificationResult;
use App\Support\NepaliDate;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records, approves, cancels and numbers receipts. A receipt belongs to a student and is
 * allocated to their dues oldest first (each invoice's late fine before its fee); money above
 * the dues is kept on the receipt as "unallocated" (refund or hold as advance), never absorbed.
 * All changes to invoices' paid/fine totals go through here.
 */
class PaymentService
{
    public function __construct(private FeeSettings $settings, private AuditLogger $audit) {}

    /** Late fine due if the invoice were paid on $date (flat, charged once per invoice). */
    public function pendingFine(FeeInvoice $invoice, ?DateTimeInterface $date = null): int
    {
        $date = Carbon::instance($date ?? today())->startOfDay();
        $late = $date->gt($invoice->due_on->copy()->addDays($this->settings->graceDays()));

        return $late && $invoice->fine === 0 && $invoice->balance() > 0 ? $this->settings->lateFine() : 0;
    }

    /**
     * A student's outstanding invoices, oldest first, each with ->pending_fine and ->due set.
     *
     * @return Collection<int, FeeInvoice>
     */
    public function dues(Student $student, ?DateTimeInterface $date = null, bool $waiveFine = false, bool $lock = false): Collection
    {
        return FeeInvoice::where('student_id', $student->id)->outstanding()
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->orderBy('due_on')->orderBy('id')->get()
            ->each(function (FeeInvoice $invoice) use ($date, $waiveFine) {
                $invoice->pending_fine = $waiveFine ? 0 : $this->pendingFine($invoice, $date);
                $invoice->due = $invoice->balance() + $invoice->pending_fine;
            })
            ->filter(fn ($i) => $i->due > 0)->values();
    }

    /**
     * Record money received. Counter payments may not exceed the dues (partial is fine);
     * a verified online payment is always recorded, any excess is kept as unallocated.
     * Collectors other than school admins cannot add cash to a day already handed over.
     */
    public function record(Student $student, int $amount, PaymentMethod $method, Carbon $paidOn, ?string $reference = null, ?User $by = null, ?int $tendered = null, bool $waiveFine = false, ?FeeOnlinePayment $online = null): FeePayment
    {
        return DB::transaction(function () use ($student, $amount, $method, $paidOn, $reference, $by, $tendered, $waiveFine, $online) {
            if ($method === PaymentMethod::Cash && $by && ! $by->isSchoolAdmin() && $this->isHandedOver($by, $paidOn)) {
                throw new CashDayClosedException('Cash for '.$paidOn->format('Y-m-d').' ('.NepaliDate::bs($paidOn, 'Y-m-d').' BS) has already been handed over. Ask a school admin to record this receipt.');
            }

            $dues = $this->dues($student, $paidOn, $waiveFine, lock: true);
            $total = $dues->sum('due');
            if ($amount <= 0) {
                throw new InvalidArgumentException('The amount must be more than zero.');
            }
            if (! $online && $amount > $total) {
                throw new InvalidArgumentException('The amount is more than the dues ('.Money::format($total).').');
            }
            if ($tendered !== null && $tendered < $amount) {
                throw new InvalidArgumentException('The cash received is less than the amount being paid.');
            }

            $pending = $method === PaymentMethod::Bank && $this->settings->bankRequiresApproval() && $by && ! $by->isSchoolAdmin();
            [$plan, $unallocated] = $this->plan($dues, $amount);

            [$fiscalYear, $sequence] = $this->nextReceiptNumber($paidOn);
            $payment = FeePayment::create([
                'student_id' => $student->id, 'fee_online_payment_id' => $online?->id,
                'fiscal_year' => $fiscalYear, 'sequence' => $sequence,
                'receipt_no' => $fiscalYear.'-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
                'amount' => $amount, 'fine' => array_sum(array_column($plan, 'fine')), 'unallocated' => $unallocated,
                'tendered' => $method === PaymentMethod::Cash ? $tendered : null,
                'method' => $method, 'reference' => $reference, 'paid_on' => $paidOn,
                'received_by' => $by?->id, 'approval' => $pending ? 'pending' : 'approved',
                'is_test' => (bool) $online?->isTest(),
            ]);
            // A pending deposit's allocation is only a preview: decide() plans it again on approval.
            foreach ($plan as $row) {
                $payment->allocations()->create($row);
            }
            if (! $pending) {
                $this->apply($payment, 1);
            }

            $this->audit->log('fee.payment.recorded', $payment, array_filter([
                'receipt_no' => $payment->receipt_no, 'amount' => $amount, 'fine' => $payment->fine,
                'unallocated' => $unallocated ?: null, 'method' => $method->value, 'approval' => $payment->approval,
                'test' => $payment->is_test ?: null,
            ], fn ($value) => $value !== null));

            return $payment;
        });
    }

    /**
     * Admin decision on a pending bank deposit. On approval the allocation is planned again against
     * the dues as they are now (other payments may have come in meanwhile), so a fine is charged once
     * and anything above the current dues is kept as unallocated instead of overpaying invoices.
     */
    public function decide(FeePayment $payment, bool $approve, User $by): void
    {
        DB::transaction(function () use ($payment, $approve, $by) {
            $payment = FeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! $payment->isPending() || $payment->isCancelled()) {
                return;
            }

            if ($approve) {
                $student = Student::withTrashed()->findOrFail($payment->student_id);
                [$plan, $unallocated] = $this->plan($this->dues($student, $payment->paid_on, lock: true), $payment->amount);
                $payment->allocations()->delete();
                foreach ($plan as $row) {
                    $payment->allocations()->create($row);
                }
                $payment->forceFill(['fine' => array_sum(array_column($plan, 'fine')), 'unallocated' => $unallocated]);
            }

            $payment->forceFill(['approval' => $approve ? 'approved' : 'rejected', 'approved_by' => $by->id, 'approved_at' => now()])->save();
            if ($approve) {
                $this->apply($payment, 1);
            }
            $this->audit->log($approve ? 'fee.payment.approved' : 'fee.payment.rejected', $payment, array_filter([
                'receipt_no' => $payment->receipt_no,
                'unallocated' => $approve && $payment->unallocated > 0 ? $payment->unallocated : null,
            ]));
        });
    }

    /** Cancel a receipt (it keeps its number) and take its amounts back off the invoices. */
    public function cancel(FeePayment $payment, string $reason, User $by): void
    {
        DB::transaction(function () use ($payment, $reason, $by) {
            $payment = FeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isCancelled()) {
                return;
            }
            if ($payment->approval === 'approved') {
                $this->apply($payment, -1);
            }
            $payment->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $by->id, 'cancel_reason' => $reason])->save();

            $this->audit->log('fee.receipt.cancelled', $payment, [
                'receipt_no' => $payment->receipt_no, 'amount' => $payment->amount, 'reason' => $reason,
            ]);
        });
    }

    /**
     * Turn a gateway-confirmed online payment into a receipt. Idempotent: a second callback (or a
     * browser refresh, or the reconcile command) finds it already completed and returns its receipt.
     * Returns null, without settling, when the gateway confirmed a different amount than expected
     * (status "review", for an admin) or when a sandbox payment reaches the live site (status "failed").
     */
    public function settleOnline(FeeOnlinePayment $online, VerificationResult $verification): ?FeePayment
    {
        return DB::transaction(function () use ($online, $verification) {
            $online = FeeOnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if ($online->status === 'completed') {
                return FeePayment::where('fee_online_payment_id', $online->id)->firstOrFail();
            }
            if ($verification->status !== VerificationResult::COMPLETED) {
                throw new InvalidArgumentException('Only a payment the gateway reports as completed can be settled.');
            }

            if ($online->isTest() && ! FeeSettings::allowsTestPayments()) {
                $online->forceFill(['status' => 'failed', 'status_note' => 'Test-mode (sandbox) payment refused on the live site.', 'response' => $verification->raw, 'checked_at' => now()])->save();
                $this->audit->log('fee.online.test_refused', $online, ['transaction_uuid' => $online->transaction_uuid]);

                return null;
            }

            if ($verification->amount !== $online->amount) {
                $confirmed = $verification->amount === null ? 'no amount' : Money::format($verification->amount);
                $online->forceFill([
                    'status' => 'review', 'response' => $verification->raw, 'checked_at' => now(),
                    'gateway_txn' => $verification->transactionId ?: $online->gateway_txn,
                    'status_note' => "The gateway confirmed {$confirmed}, but ".Money::format($online->amount).' was expected. Not settled.',
                ])->save();
                $this->audit->log('fee.online.amount_mismatch', $online, [
                    'transaction_uuid' => $online->transaction_uuid, 'expected' => $online->amount, 'confirmed' => $verification->amount,
                ]);

                return null;
            }

            $gatewayTxn = $verification->transactionId ?: $online->transaction_uuid;
            $online->forceFill(['status' => 'completed', 'status_note' => null, 'gateway_txn' => $gatewayTxn, 'response' => $verification->raw, 'verified_at' => now(), 'checked_at' => now()])->save();
            $student = Student::withTrashed()->findOrFail($online->student_id);

            return $this->record($student, $online->amount, PaymentMethod::from($online->gateway), today(), $gatewayTxn, online: $online);
        });
    }

    /**
     * Split an amount over dues: oldest first, each invoice's pending fine before its fee.
     *
     * @param  Collection<int, FeeInvoice>  $dues  from dues()
     * @return array{0: list<array{fee_invoice_id: int, amount: int, fine: int}>, 1: int} [allocation rows, amount left over]
     */
    private function plan(Collection $dues, int $amount): array
    {
        $plan = [];
        $left = $amount;
        foreach ($dues as $invoice) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, $invoice->due);
            $plan[] = ['fee_invoice_id' => $invoice->id, 'amount' => $take, 'fine' => min($take, $invoice->pending_fine)];
            $left -= $take;
        }

        return [$plan, $left];
    }

    /** The collector's cash for that day was already handed over to an admin. */
    private function isHandedOver(User $collector, DateTimeInterface $date): bool
    {
        return FeeDayClosing::where('user_id', $collector->id)->whereDate('closed_on', $date->format('Y-m-d'))->exists();
    }

    /** Add (+1) or remove (-1) a receipt's allocations on its invoices. */
    private function apply(FeePayment $payment, int $direction): void
    {
        foreach (FeePaymentAllocation::where('fee_payment_id', $payment->id)->get() as $allocation) {
            $invoice = FeeInvoice::whereKey($allocation->fee_invoice_id)->lockForUpdate()->firstOrFail();
            $invoice->paid = max(0, $invoice->paid + $direction * $allocation->amount);
            $invoice->fine = max(0, $invoice->fine + $direction * $allocation->fine);
            $invoice->syncStatus();
            $invoice->save();
        }
    }

    /** @return array{0: string, 1: int} [fiscal year, sequence]; call inside a transaction. */
    private function nextReceiptNumber(Carbon $paidOn): array
    {
        $fiscalYear = BsCalendar::fiscalYear($paidOn);
        $counter = FeeReceiptCounter::where('fiscal_year', $fiscalYear)->lockForUpdate()->first()
            ?? FeeReceiptCounter::create(['fiscal_year' => $fiscalYear, 'last_number' => 0]);
        $counter->increment('last_number');

        return [$fiscalYear, $counter->last_number];
    }
}
