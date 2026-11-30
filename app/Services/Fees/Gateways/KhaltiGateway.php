<?php

namespace App\Services\Fees\Gateways;

use App\Models\Fees\FeeOnlinePayment;
use App\Services\Fees\FeeSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Khalti KPG-2 (ePayment). initiate returns a pidx and a payment_url; after payment Khalti
 * redirects back with query parameters that are NOT trusted: the lookup API decides.
 */
class KhaltiGateway implements PaymentGateway
{
    public const URLS = [
        'sandbox' => 'https://dev.khalti.com/api/v2/epayment/',
        'production' => 'https://khalti.com/api/v2/epayment/',
    ];

    public function __construct(private FeeSettings $settings) {}

    public function key(): string
    {
        return 'khalti';
    }

    public function label(): string
    {
        return 'Khalti';
    }

    public function isConfigured(): bool
    {
        return $this->settings->enabled('khalti') && $this->secret();
    }

    public function initiate(FeeOnlinePayment $payment, string $returnUrl, string $failureUrl, string $websiteUrl): GatewayRedirect
    {
        try {
            $response = $this->client($payment->mode)->post('initiate/', [
                'return_url' => $returnUrl,
                'website_url' => $websiteUrl,
                'amount' => $payment->amount, // paisa
                'purchase_order_id' => $payment->transaction_uuid,
                'purchase_order_name' => 'School fee '.$payment->transaction_uuid,
            ]);
        } catch (Throwable) {
            throw new GatewayException('Khalti could not be reached. Please try again.');
        }

        $pidx = $response->json('pidx');
        $url = $response->json('payment_url');
        if (! $response->successful() || ! is_string($pidx) || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new GatewayException('Khalti did not accept the payment request.');
        }
        $payment->forceFill(['gateway_ref' => $pidx])->save();

        return new GatewayRedirect($url);
    }

    public function findPayment(Request $request): ?FeeOnlinePayment
    {
        $pidx = $request->query('pidx');
        if (! is_string($pidx) || $pidx === '') {
            return null;
        }

        return FeeOnlinePayment::where('gateway', 'khalti')->where('gateway_ref', $pidx)->first();
    }

    public function verify(FeeOnlinePayment $payment): VerificationResult
    {
        if (! $payment->gateway_ref) {
            return VerificationResult::failed('The payment was never started at Khalti.');
        }

        try {
            $response = $this->client($payment->mode)->post('lookup/', ['pidx' => $payment->gateway_ref]);
        } catch (Throwable) {
            return new VerificationResult(VerificationResult::PENDING, error: 'Khalti could not be reached.');
        }

        $body = (array) $response->json();
        if (! $response->successful() || ($body['pidx'] ?? null) !== $payment->gateway_ref) {
            return new VerificationResult(VerificationResult::PENDING, raw: $body, error: 'Khalti did not confirm this payment yet.');
        }

        $status = (string) ($body['status'] ?? '');
        $amount = isset($body['total_amount']) && is_numeric($body['total_amount']) ? (int) $body['total_amount'] : null;

        return match ($status) {
            'Completed' => new VerificationResult(VerificationResult::COMPLETED, $amount, (string) ($body['transaction_id'] ?? ''), $body),
            'Pending', 'Initiated' => new VerificationResult(VerificationResult::PENDING, $amount, null, $body),
            default => VerificationResult::failed("Khalti reported the payment as {$status}.", $body),
        };
    }

    private function client(string $mode)
    {
        return Http::timeout(15)->acceptJson()->asJson()
            ->baseUrl(self::URLS[$mode] ?? self::URLS['sandbox'])
            ->withHeaders(['Authorization' => 'Key '.$this->secret()]);
    }

    private function secret(): ?string
    {
        return $this->settings->secret('fees_khalti_secret_key');
    }
}
