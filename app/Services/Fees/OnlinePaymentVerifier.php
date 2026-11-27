<?php

namespace App\Services\Fees;

use App\Models\Fees\FeeOnlinePayment;
use App\Services\Fees\Gateways\GatewayManager;
use App\Services\Fees\Gateways\VerificationResult;
use Illuminate\Support\Facades\DB;

/**
 * Asks the gateway, server to server, what happened to an online payment and acts on the answer.
 * Used when the payer comes back from the gateway and by fees:reconcile-online.
 * - "completed" is final: no later answer changes it (settlement goes through PaymentService::settleOnline).
 * - "pending", "ambiguous" or an unreachable gateway leaves it pending, to be checked again later.
 * - only a definite "not paid" answer marks it failed (and a failed one can still complete later).
 * - "review" (amount mismatch) waits for an admin and is not checked again automatically.
 */
class OnlinePaymentVerifier
{
    public function __construct(private GatewayManager $gateways, private PaymentService $payments) {}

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
