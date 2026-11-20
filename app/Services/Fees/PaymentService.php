<?php

namespace App\Services\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Models\Fees\FeePaymentAllocation;
use App\Models\Fees\FeeReceiptCounter;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records, approves, cancels and numbers receipts. A receipt belongs to a student and is
 * allocated to their dues oldest first (each invoice's late fine before its fee).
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
     * a verified online payment is always recorded, any excess stays unallocated.
     */
    public function record(Student $student, int $amount, PaymentMethod $method, Carbon $paidOn, ?string $reference = null, ?User $by = null, ?int $tendered = null, bool $waiveFine = false, ?FeeOnlinePayment $online = null): FeePayment
    {
        return DB::transaction(function () use ($student, $amount, $method, $paidOn, $reference, $by, $tendered, $waiveFine, $online) {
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

            // Plan the allocation: oldest first, fine before fee.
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

            [$fiscalYear, $sequence] = $this->nextReceiptNumber($paidOn);
            $payment = FeePayment::create([
                'student_id' => $student->id, 'fee_online_payment_id' => $online?->id,
                'fiscal_year' => $fiscalYear, 'sequence' => $sequence,
                'receipt_no' => $fiscalYear.'-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
                'amount' => $amount, 'fine' => array_sum(array_column($plan, 'fine')),
                'tendered' => $method === PaymentMethod::Cash ? $tendered : null,
                'method' => $method, 'reference' => $reference, 'paid_on' => $paidOn,
                'received_by' => $by?->id, 'approval' => $pending ? 'pending' : 'approved',
            ]);
            foreach ($plan as $row) {
                $payment->allocations()->create($row);
            }
            if (! $pending) {
                $this->apply($payment, 1);
            }

            $this->audit->log('fee.payment.recorded', $payment, [
                'receipt_no' => $payment->receipt_no, 'amount' => $amount, 'fine' => $payment->fine,
                'method' => $method->value, 'approval' => $payment->approval,
            ]);

            return $payment;
        });
    }

    /** Admin decision on a pending bank deposit. */
    public function decide(FeePayment $payment, bool $approve, User $by): void
    {
        DB::transaction(function () use ($payment, $approve, $by) {
            $payment = FeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! $payment->isPending() || $payment->isCancelled()) {
                return;
            }
            $payment->forceFill(['approval' => $approve ? 'approved' : 'rejected', 'approved_by' => $by->id, 'approved_at' => now()])->save();
            if ($approve) {
                $this->apply($payment, 1);
            }
            $this->audit->log($approve ? 'fee.payment.approved' : 'fee.payment.rejected', $payment, ['receipt_no' => $payment->receipt_no]);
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
     * Turn a gateway-verified online payment into a receipt. Idempotent: a second callback
     * (or a browser refresh) finds the payment already completed and returns its receipt.
     */
    public function settleOnline(FeeOnlinePayment $online, string $gatewayTxn, array $response): FeePayment
    {
        return DB::transaction(function () use ($online, $gatewayTxn, $response) {
            $online = FeeOnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if ($online->status === 'completed') {
                return FeePayment::where('fee_online_payment_id', $online->id)->firstOrFail();
            }

            $online->forceFill(['status' => 'completed', 'gateway_txn' => $gatewayTxn, 'response' => $response, 'verified_at' => now()])->save();
            $student = Student::withTrashed()->findOrFail($online->student_id);

            return $this->record($student, $online->amount, PaymentMethod::from($online->gateway), today(), $gatewayTxn, online: $online);
        });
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
