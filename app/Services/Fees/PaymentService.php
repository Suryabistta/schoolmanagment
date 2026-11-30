<?php

namespace App\Services\Fees;

use App\Enums\Fees\CreditEntryType;
use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeCreditEntry;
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
use App\Services\Push\StaffAlerts;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Records, approves, cancels and numbers receipts. A receipt belongs to a student and is
 * allocated to their dues oldest first (each invoice's late fine before its fee); money above
 * the dues is kept as the student's advance (credit ledger, FeeCreditEntry), never absorbed.
 * The advance pays later invoices (applyAdvance) or is refunded (refundAdvance).
 * All changes to invoices' paid/fine totals go through here.
 */
class PaymentService
{
    public function __construct(private FeeSettings $settings, private AuditLogger $audit, private StaffAlerts $alerts) {}

    /** Late fine due if the invoice were paid on $date (flat, charged once per monthly invoice; one-off charges have none). */
    public function pendingFine(FeeInvoice $invoice, ?DateTimeInterface $date = null): int
    {
        if ($invoice->isCharge()) {
            return 0;
        }

        $date = Carbon::instance($date ?? today())->startOfDay();
        $late = $date->gt($invoice->due_on->copy()->addDays($this->settings->graceDays()));

        return $late && $invoice->fine === 0 && $invoice->balance() > 0 ? $this->settings->lateFine() : 0;
    }

    /**
     * A student's outstanding invoices, oldest first, each with ->pending_fine and ->due set.
     * $exceptLibraryFines leaves out library fines (for paying dues from the advance automatically).
     *
     * @return Collection<int, FeeInvoice>
     */
    public function dues(Student $student, ?DateTimeInterface $date = null, bool $waiveFine = false, bool $lock = false, bool $exceptLibraryFines = false): Collection
    {
        return FeeInvoice::where('student_id', $student->id)->outstanding()
            ->when($exceptLibraryFines, fn ($q) => $q->whereNull('book_issue_id'))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->orderBy('due_on')->orderBy('id')->get()
            ->each(function (FeeInvoice $invoice) use ($date, $waiveFine) {
                $invoice->pending_fine = $waiveFine ? 0 : $this->pendingFine($invoice, $date);
                $invoice->due = $invoice->balance() + $invoice->pending_fine;
            })
            ->filter(fn ($i) => $i->due > 0)->values();
    }

    /** The student's advance (credit) held now, in paisa. */
    public function advance(Student $student): int
    {
        return FeeCreditEntry::balanceFor($student->id);
    }

    /**
     * At a glance, for the student's profile: dues now (with late fines), advance held, last receipt that counts.
     *
     * @return array{due: int, advance: int, last_payment: ?FeePayment}
     */
    public function summary(Student $student): array
    {
        return [
            'due' => (int) $this->dues($student)->sum('due'),
            'advance' => $this->advance($student),
            'last_payment' => FeePayment::where('student_id', $student->id)->settled()->latest('paid_on')->latest('id')->first(),
        ];
    }

    /**
     * Record money received. A counter payment above the dues needs $keepAdvance (the collector confirmed
     * keeping the extra as advance); a verified online payment is always recorded. Any excess becomes the
     * student's advance once the receipt counts (a receipt waiting for approval: on approval).
     * A bank deposit, cheque or QR / wallet receipt recorded by someone other than a school admin waits for an
     * admin's approval when fee settings say so (FeeSettings::requiresApproval).
     * Collectors other than school admins cannot add cash to a day already handed over.
     * $requestId: the app's UUID for this collection (unique per school), so a retry cannot save a second receipt.
     */
    public function record(Student $student, int $amount, PaymentMethod $method, Carbon $paidOn, ?string $reference = null, ?User $by = null, ?int $tendered = null, bool $waiveFine = false, ?FeeOnlinePayment $online = null, bool $keepAdvance = false, ?string $requestId = null): FeePayment
    {
        return DB::transaction(function () use ($student, $amount, $method, $paidOn, $reference, $by, $tendered, $waiveFine, $online, $keepAdvance, $requestId) {
            if ($method === PaymentMethod::Cash && $by && ! $by->isSchoolAdmin() && $this->isHandedOver($by, $paidOn)) {
                throw new CashDayClosedException('Cash for '.$paidOn->format('Y-m-d').' ('.NepaliDate::bs($paidOn, 'Y-m-d').' BS) has already been handed over. Ask a school admin to record this receipt.');
            }

            $dues = $this->dues($student, $paidOn, $waiveFine, lock: true);
            $total = $dues->sum('due');
            if ($amount <= 0) {
                throw new InvalidArgumentException('The amount must be more than zero.');
            }
            if (! $online && $amount > $total && ! $keepAdvance) {
                throw new ExcessNotConfirmedException($amount - $total, $total);
            }
            if ($tendered !== null && $tendered < $amount) {
                throw new InvalidArgumentException('The cash received is less than the amount being paid.');
            }

            $pending = $by && ! $by->isSchoolAdmin() && $this->settings->requiresApproval($method);
            [$plan, $unallocated] = $this->plan($dues, $amount);

            [$fiscalYear, $sequence] = $this->nextReceiptNumber($paidOn);
            $payment = FeePayment::create([
                'student_id' => $student->id, 'fee_online_payment_id' => $online?->id,
                'fiscal_year' => $fiscalYear, 'sequence' => $sequence,
                'receipt_no' => $fiscalYear.'-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
                'amount' => $amount, 'fine' => array_sum(array_column($plan, 'fine')), 'unallocated' => $unallocated,
                'tendered' => $method === PaymentMethod::Cash ? $tendered : null,
                'method' => $method, 'reference' => $reference, 'paid_on' => $paidOn,
                'received_by' => $by?->id, 'request_id' => $requestId, 'approval' => $pending ? 'pending' : 'approved',
                'is_test' => (bool) $online?->isTest(),
            ]);
            // A pending receipt's allocation is only a preview: decide() plans it again on approval.
            foreach ($plan as $row) {
                $payment->allocations()->create($row);
            }
            if (! $pending) {
                $this->apply($payment, 1);
                $this->keepAsAdvance($payment, $by);
            }

            $this->audit->log('fee.payment.recorded', $payment, array_filter([
                'receipt_no' => $payment->receipt_no, 'amount' => $amount, 'fine' => $payment->fine,
                'unallocated' => $unallocated ?: null, 'method' => $method->value, 'approval' => $payment->approval,
                'test' => $payment->is_test ?: null,
            ], fn ($value) => $value !== null));
            $this->alerts->receiptAwaitingApproval($payment); // only when pending: the admins' phones, once this commits

            return $payment;
        });
    }

    /**
     * Admin decision on a pending receipt (bank deposit, cheque or QR / wallet). On approval the allocation is planned again against
     * the dues as they are now (other payments may have come in meanwhile), so a fine is charged once
     * and anything above the current dues is kept as the student's advance instead of overpaying invoices.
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
                $this->keepAsAdvance($payment, $by);
            }
            $this->audit->log($approve ? 'fee.payment.approved' : 'fee.payment.rejected', $payment, array_filter([
                'receipt_no' => $payment->receipt_no,
                'unallocated' => $approve && $payment->unallocated > 0 ? $payment->unallocated : null,
            ]));
        });
    }

    /**
     * Cancel a receipt (it keeps its number) and take its amounts back off the invoices, including what its
     * advance paid later. What is left of its advance is taken back. A receipt whose advance was partly
     * refunded cannot be cancelled: that money has already gone back to the payer.
     */
    public function cancel(FeePayment $payment, string $reason, User $by): void
    {
        DB::transaction(function () use ($payment, $reason, $by) {
            $payment = FeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->isCancelled()) {
                return;
            }

            $entries = FeeCreditEntry::where('fee_payment_id', $payment->id)->lockForUpdate()->get();
            $refunded = -(int) $entries->where('type', CreditEntryType::Refund)->sum('amount');
            if ($refunded > 0) {
                throw new InvalidArgumentException(Money::format($refunded)." of this receipt's advance has been refunded, so the receipt cannot be cancelled.");
            }

            if ($payment->approval === 'approved') {
                $this->apply($payment, -1);
            }
            $left = (int) $entries->sum('amount');
            if ($left > 0) {
                FeeCreditEntry::create([
                    'student_id' => $payment->student_id, 'fee_payment_id' => $payment->id, 'type' => CreditEntryType::Cancelled,
                    'amount' => -$left, 'entry_on' => today(), 'note' => $reason, 'created_by' => $by->id,
                ]);
            }
            $payment->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $by->id, 'cancel_reason' => $reason])->save();

            $this->audit->log('fee.receipt.cancelled', $payment, array_filter([
                'receipt_no' => $payment->receipt_no, 'amount' => $payment->amount, 'reason' => $reason,
                'advance_taken_back' => $left > 0 ? $left : null,
            ], fn ($value) => $value !== null));
        });
    }

    /**
     * Pay the student's dues from their advance, oldest dues first (late fines as on $date), drawing on the
     * oldest receipts' advance first. Each part is an allocation of the receipt the money came from
     * (from_advance), so cancelling that receipt reverses it too. Returns the paisa applied.
     * Applied automatically (new invoices, a new charge) it passes $includeLibraryFines false: library
     * fines are only paid from the advance when a collector applies it at the counter.
     */
    public function applyAdvance(Student $student, ?User $by = null, ?DateTimeInterface $date = null, bool $includeLibraryFines = true): int
    {
        return DB::transaction(function () use ($student, $by, $date, $includeLibraryFines) {
            $sources = $this->advanceSources($student);
            if ($sources === []) {
                return 0;
            }

            $date = Carbon::instance($date ?? today())->startOfDay();
            [$plan] = $this->plan($this->dues($student, $date, lock: true, exceptLibraryFines: ! $includeLibraryFines), array_sum($sources));
            $applied = 0;
            foreach ($plan as $row) {
                $amountLeft = $row['amount'];
                $fineLeft = $row['fine'];
                while ($amountLeft > 0) {
                    $paymentId = array_key_first($sources);
                    $take = min($amountLeft, $sources[$paymentId]);
                    $fine = min($take, $fineLeft);

                    $allocation = FeePaymentAllocation::create([
                        'fee_payment_id' => $paymentId, 'fee_invoice_id' => $row['fee_invoice_id'], 'amount' => $take, 'fine' => $fine, 'from_advance' => true,
                    ]);
                    $this->applyAllocation($allocation, 1);
                    FeeCreditEntry::create([
                        'student_id' => $student->id, 'fee_payment_id' => $paymentId, 'fee_invoice_id' => $row['fee_invoice_id'],
                        'type' => CreditEntryType::Applied, 'amount' => -$take, 'entry_on' => $date, 'created_by' => $by?->id,
                    ]);

                    $sources[$paymentId] -= $take;
                    if ($sources[$paymentId] <= 0) {
                        unset($sources[$paymentId]);
                    }
                    $amountLeft -= $take;
                    $fineLeft -= $fine;
                    $applied += $take;
                }
            }

            if ($applied > 0) {
                $this->audit->log('fee.advance.applied', $student, [
                    'amount' => $applied, 'invoices' => array_values(array_unique(array_column($plan, 'fee_invoice_id'))),
                ]);
            }

            return $applied;
        });
    }

    /** Give advance back to the payer (cash, bank transfer, cheque or wallet), oldest receipts' advance first. */
    public function refundAdvance(Student $student, int $amount, PaymentMethod $method, ?string $reference, ?string $note, User $by, ?Carbon $refundedOn = null): void
    {
        DB::transaction(function () use ($student, $amount, $method, $reference, $note, $by, $refundedOn) {
            $sources = $this->advanceSources($student);
            $held = array_sum($sources);
            if ($amount <= 0) {
                throw new InvalidArgumentException('The refund must be more than zero.');
            }
            if ($amount > $held) {
                throw new InvalidArgumentException('The refund is more than the advance held ('.Money::format($held).').');
            }

            $left = $amount;
            foreach ($sources as $paymentId => $available) {
                if ($left <= 0) {
                    break;
                }
                $take = min($left, $available);
                FeeCreditEntry::create([
                    'student_id' => $student->id, 'fee_payment_id' => $paymentId, 'type' => CreditEntryType::Refund, 'amount' => -$take,
                    'method' => $method, 'reference' => $reference, 'note' => $note, 'entry_on' => $refundedOn ?? today(), 'created_by' => $by->id,
                ]);
                $left -= $take;
            }

            $this->audit->log('fee.advance.refunded', $student, array_filter([
                'amount' => $amount, 'method' => $method->value, 'reference' => $reference, 'note' => $note,
            ], fn ($value) => $value !== null));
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
     * Settle an online payment under review for the amount the gateway confirmed, after a school admin checked
     * it and typed that amount (OnlinePaymentVerifier::settleConfirmed has just asked the gateway again). The
     * receipt is for the money received, recorded like any online payment: oldest dues first, anything above
     * the dues kept as advance. Audited with the admin's note.
     */
    public function settleConfirmedAmount(FeeOnlinePayment $online, VerificationResult $verification, string $note, User $by): FeePayment
    {
        return DB::transaction(function () use ($online, $verification, $note, $by) {
            $online = FeeOnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if ($online->status !== 'review') {
                throw new InvalidArgumentException(__('Only a payment under review can be settled here.'));
            }
            if ($verification->status !== VerificationResult::COMPLETED || $verification->amount === null || $verification->amount <= 0) {
                throw new InvalidArgumentException(__('The gateway does not confirm this payment now, so it cannot be settled. Check it again later or mark it failed.'));
            }
            if ($online->isTest() && ! FeeSettings::allowsTestPayments()) {
                throw new InvalidArgumentException(__('A test-mode (sandbox) payment cannot be settled on the live site.'));
            }

            $gatewayTxn = $verification->transactionId ?: ($online->gateway_txn ?: $online->transaction_uuid);
            $online->forceFill([
                'status' => 'completed', 'gateway_txn' => $gatewayTxn, 'response' => $verification->raw, 'verified_at' => now(), 'checked_at' => now(),
                // Stored data, kept in English like the gateway's own notes.
                'status_note' => mb_substr('Settled by '.$by->name.' for '.Money::format($verification->amount).' ('.Money::format($online->amount).' was expected): '.$note, 0, 255),
            ])->save();
            $student = Student::withTrashed()->findOrFail($online->student_id);
            $payment = $this->record($student, $verification->amount, PaymentMethod::from($online->gateway), today(), $gatewayTxn, online: $online);

            $this->audit->log('fee.online.settled_by_admin', $online, [
                'transaction_uuid' => $online->transaction_uuid, 'expected' => $online->amount, 'confirmed' => $verification->amount,
                'receipt_no' => $payment->receipt_no, 'note' => $note,
            ]);

            return $payment;
        });
    }

    /** A school admin marks an online payment under review, or still unconfirmed, as failed, with their reason. */
    public function markOnlineFailed(FeeOnlinePayment $online, string $note): void
    {
        DB::transaction(function () use ($online, $note) {
            $online = FeeOnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if (! in_array($online->status, ['review', 'pending'], true)) {
                throw new InvalidArgumentException(__('Only a payment under review or still unconfirmed can be marked failed.'));
            }

            $from = $online->status;
            $online->forceFill(['status' => 'failed', 'status_note' => mb_substr('Marked failed by a school admin: '.$note, 0, 255), 'checked_at' => now()])->save();
            $this->audit->log('fee.online.marked_failed', $online, ['transaction_uuid' => $online->transaction_uuid, 'from' => $from, 'note' => $note]);
        });
    }

    /**
     * Split an amount over dues: oldest first, each invoice's pending fine before its fee.
     *
     * @param  Collection<int, FeeInvoice>  $dues  from dues()
     * @return array{0: list<array{fee_invoice_id: int, amount: int, fine: int}>, 1: int} [allocation rows, amount left over]
     */
    public function plan(Collection $dues, int $amount): array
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

    /** Keep a receipt's excess as the student's advance (once it counts). */
    private function keepAsAdvance(FeePayment $payment, ?User $by): void
    {
        if ($payment->unallocated <= 0) {
            return;
        }

        FeeCreditEntry::create([
            'student_id' => $payment->student_id, 'fee_payment_id' => $payment->id, 'type' => CreditEntryType::Advance,
            'amount' => $payment->unallocated, 'entry_on' => $payment->paid_on, 'created_by' => $by?->id,
        ]);
    }

    /**
     * Advance left per receipt, oldest receipt first (locked: call inside a transaction).
     *
     * @return array<int, int> fee_payment_id => paisa
     */
    private function advanceSources(Student $student): array
    {
        $sources = FeeCreditEntry::where('student_id', $student->id)->lockForUpdate()->get(['fee_payment_id', 'amount'])
            ->groupBy('fee_payment_id')
            ->map(fn (Collection $entries) => (int) $entries->sum('amount'))
            ->filter(fn (int $left) => $left > 0)
            ->all();
        ksort($sources);

        return $sources;
    }

    /** The collector's cash for that day was already handed over to an admin. */
    public function isHandedOver(User $collector, DateTimeInterface $date): bool
    {
        return FeeDayClosing::where('user_id', $collector->id)->whereDate('closed_on', $date->format('Y-m-d'))->exists();
    }

    /** Add (+1) or remove (-1) a receipt's allocations (including those applied later from its advance) on its invoices. */
    private function apply(FeePayment $payment, int $direction): void
    {
        foreach (FeePaymentAllocation::where('fee_payment_id', $payment->id)->get() as $allocation) {
            $this->applyAllocation($allocation, $direction);
        }
    }

    private function applyAllocation(FeePaymentAllocation $allocation, int $direction): void
    {
        $invoice = FeeInvoice::whereKey($allocation->fee_invoice_id)->lockForUpdate()->firstOrFail();
        $invoice->paid = max(0, $invoice->paid + $direction * $allocation->amount);
        $invoice->fine = max(0, $invoice->fine + $direction * $allocation->fine);
        $invoice->syncStatus();
        $invoice->save();
    }

    /**
     * One statement creates the school's counter for the fiscal year or adds one to it, and the row
     * stays locked until the receipt is saved, so numbers are gapless and never repeat. Two cashiers
     * issuing the year's first receipt (1 Shrawan) at once therefore queue on the row: a locking read
     * of a missing row followed by an insert would deadlock, or fail on the unique index.
     *
     * @return array{0: string, 1: int} [fiscal year, sequence]; call inside a transaction.
     */
    private function nextReceiptNumber(Carbon $paidOn): array
    {
        $fiscalYear = BsCalendar::fiscalYear($paidOn);
        FeeReceiptCounter::query()->upsert(
            [['school_id' => app(CurrentSchool::class)->getOrFail()->id, 'fiscal_year' => $fiscalYear, 'last_number' => 1]],
            ['school_id', 'fiscal_year'],
            ['last_number' => DB::raw('last_number + 1')],
        );

        return [$fiscalYear, (int) FeeReceiptCounter::where('fiscal_year', $fiscalYear)->lockForUpdate()->value('last_number')];
    }
}
