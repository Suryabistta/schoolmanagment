<?php

namespace App\Services\Fees\Gateways;

use App\Models\Fees\FeeOnlinePayment;
use Illuminate\Http\Request;

/**
 * An online payment provider. Drivers never mark anything paid themselves: OnlinePaymentVerifier asks
 * verify() (a server-to-server call to the gateway) and only a "completed" result with the
 * expected amount is settled, through PaymentService::settleOnline().
 */
interface PaymentGateway
{
    public function key(): string;

    public function label(): string;

    /** Enabled for the school and has credentials. */
    public function isConfigured(): bool;

    /** Start a payment; may call the gateway (Khalti) or only sign a form (eSewa). */
    public function initiate(FeeOnlinePayment $payment, string $returnUrl, string $failureUrl, string $websiteUrl): GatewayRedirect;

    /** Which of our online payments a return/callback request is about (unverified). */
    public function findPayment(Request $request): ?FeeOnlinePayment;

    /** Ask the gateway, server to server, what really happened. */
    public function verify(FeeOnlinePayment $payment): VerificationResult;
}
