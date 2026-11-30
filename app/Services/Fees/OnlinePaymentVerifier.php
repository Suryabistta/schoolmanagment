<?php

namespace App\Services\Fees;

use App\Models\Fees\FeeOnlinePayment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Fees\Gateways\GatewayManager;
use App\Services\Fees\Gateways\VerificationResult;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Asks the gateway, server to server, what happened to an online payment and acts on the answer.
 * Used when the payer comes back from the gateway and by fees:reconcile-online.
 * - "completed" is final: no later answer changes it (settlement goes through PaymentService::settleOnline).
 * - "pending", "ambiguous" or an unreachable gateway leaves it pending, to be checked again later.
 * - only a definite "not paid" answer marks it failed (and a failed one can still complete later).
 * - "review" (amount mismatch) waits for an admin and is not checked again automatically; a school admin can
 *   check it again (recheck), settle the amount the gateway confirmed (settleConfirmed) or mark it failed.
 */
class OnlinePaymentVerifier
{
    public function __construct(private GatewayManager $gateways, private PaymentService $payments, private AuditLogger $audit) {}

    /** @return string the payment's status afterwards: completed | pending | review | failed */
    public function check(FeeOnlinePayment $online): string
    {
        if (in_array($online->status, ['completed', 'review'], true)) {
            return $online->status;
        }
        $driver = $this->gateways->driver($online->gateway);
        if (! $driver) {
            return $online->status;
        }
        if ($online->isTest() && ! FeeSettings::allowsTestPayments()) {
            return $this->note($online, 'failed', 'Test-mode (sandbox) payment refused on the live site.');
        }

        $result = $driver->verify($online);

        if ($result->status === VerificationResult::COMPLETED) {
            $this->payments->settleOnline($online, $result);

            return (string) FeeOnlinePayment::whereKey($online->id)->value('status');
        }

        return $this->note($online, $result->status === VerificationResult::FAILED ? 'failed' : 'pending', $result->error, $result->raw);
    }

    /**
     * "Check again now" from the admin receipts page, for a payment under review or still unconfirmed.
     * A payment under review is asked about again too: if the gateway now confirms the expected amount it is
     * settled; any other answer leaves it under review with the latest answer in its note.
     *
     * @return string the payment's status afterwards
     *
     * @throws InvalidArgumentException when the payment is neither under review nor unconfirmed
     */
    public function recheck(FeeOnlinePayment $online): string
    {
        if (! in_array($online->status, ['review', 'pending'], true)) {
            throw new InvalidArgumentException(__('This payment is no longer waiting to be checked.'));
        }
        $before = $online->status;
        $status = $before === 'review' ? $this->recheckReview($online) : $this->check($online);

        $this->audit->log('fee.online.rechecked', $online, ['transaction_uuid' => $online->transaction_uuid, 'from' => $before, 'to' => $status]);

        return $status;
    }

    /**
     * Settle a payment under review for the amount the gateway confirmed, once a school admin has checked it
     * and typed that amount. The gateway is asked again first: only a payment it reports as completed, for
     * exactly that amount, is settled (PaymentService::settleConfirmedAmount).
     *
     * @throws InvalidArgumentException when the gateway does not confirm the payment or the amount differs
     */
    public function settleConfirmed(FeeOnlinePayment $online, int $amount, string $note, User $by): void
    {
        if ($online->status !== 'review') {
            throw new InvalidArgumentException(__('Only a payment under review can be settled here.'));
        }
        $driver = $this->gateways->driver($online->gateway) ?? throw new InvalidArgumentException(__('This gateway is not available, so the payment cannot be checked.'));

        $result = $driver->verify($online);
        if ($result->status !== VerificationResult::COMPLETED || $result->amount === null || $result->amount <= 0) {
            throw new InvalidArgumentException(__('The gateway does not confirm this payment now, so it cannot be settled. Check it again later or mark it failed.'));
        }
        if ($result->amount !== $amount) {
            throw new InvalidArgumentException(__('The gateway confirms :confirmed, not the :typed you entered.', ['confirmed' => Money::format($result->amount), 'typed' => Money::format($amount)]));
        }

        $this->payments->settleConfirmedAmount($online, $result, $note, $by);
    }

    /** A payment under review, asked about again: settled if the gateway now confirms the expected amount. */
    private function recheckReview(FeeOnlinePayment $online): string
    {
        $driver = $this->gateways->driver($online->gateway);
        if (! $driver) {
            return $online->status;
        }

        $result = $driver->verify($online);
        if ($result->status === VerificationResult::COMPLETED) {
            $this->payments->settleOnline($online, $result);

            return (string) FeeOnlinePayment::whereKey($online->id)->value('status');
        }

        $online->forceFill([
            'status_note' => mb_substr('Checked again: the gateway now answers "'.($result->error ?: $result->status).'". Still under review.', 0, 255),
            'checked_at' => now(),
        ])->save();

        return $online->status;
    }

    /** Store a non-final answer. A completed (or under-review) payment is never changed. */
    private function note(FeeOnlinePayment $online, string $status, ?string $reason, array $raw = []): string
    {
        return DB::transaction(function () use ($online, $status, $reason, $raw) {
            $online = FeeOnlinePayment::whereKey($online->id)->lockForUpdate()->firstOrFail();
            if (in_array($online->status, ['completed', 'review'], true)) {
                return $online->status;
            }
            $online->forceFill(['status' => $status, 'status_note' => $reason, 'checked_at' => now(), ...($raw ? ['response' => $raw] : [])])->save();

            return $status;
        });
    }
}
