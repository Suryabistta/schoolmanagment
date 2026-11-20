<?php

namespace App\Services\Fees\Gateways;

use App\Models\Fees\FeeOnlinePayment;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * eSewa ePay v2. The payer is sent to eSewa with an HMAC-SHA256 signed form; on return eSewa
 * gives a base64 JSON "data" blob (signed too). The blob is only used to find our record:
 * payment is confirmed by the transaction status API.
 */
class EsewaGateway implements PaymentGateway
{
    public const URLS = [
        'sandbox' => ['form' => 'https://rc-epay.esewa.com.np/api/epay/main/v2/form', 'status' => 'https://rc.esewa.com.np/api/epay/transaction/status/'],
        'production' => ['form' => 'https://epay.esewa.com.np/api/epay/main/v2/form', 'status' => 'https://esewa.com.np/api/epay/transaction/status/'],
    ];

    public function __construct(private FeeSettings $settings) {}

    public function key(): string
    {
        return 'esewa';
    }

    public function label(): string
    {
        return 'eSewa';
    }

    public function isConfigured(): bool
    {
        return $this->settings->enabled('esewa') && $this->merchantCode() && $this->secret();
    }

    public function initiate(FeeOnlinePayment $payment, string $returnUrl, string $failureUrl, string $websiteUrl): GatewayRedirect
    {
        $total = Money::decimal($payment->amount);
        $fields = [
            'amount' => $total, 'tax_amount' => '0', 'total_amount' => $total,
            'transaction_uuid' => $payment->transaction_uuid, 'product_code' => $this->merchantCode(),
            'product_service_charge' => '0', 'product_delivery_charge' => '0',
            'success_url' => $returnUrl, 'failure_url' => $failureUrl,
            'signed_field_names' => 'total_amount,transaction_uuid,product_code',
        ];
        $fields['signature'] = $this->sign($fields, $fields['signed_field_names']);

        return new GatewayRedirect(self::URLS[$this->settings->mode('esewa')]['form'], 'POST', $fields);
    }

    public function findPayment(Request $request): ?FeeOnlinePayment
    {
        $data = $this->decode((string) $request->query('data'));
        // A failure redirect carries no data; we put our own reference on the failure URL.
        $uuid = $data['transaction_uuid'] ?? $request->query('ref');
        if (! is_string($uuid) || $uuid === '') {
            return null;
        }
        if ($data && ! $this->validSignature($data)) {
            return null; // forged or tampered blob
        }

        return FeeOnlinePayment::where('gateway', 'esewa')->where('transaction_uuid', $uuid)->first();
    }

    public function verify(FeeOnlinePayment $payment): VerificationResult
    {
        try {
            $response = Http::timeout(15)->acceptJson()->get(self::URLS[$payment->mode]['status'], [
                'product_code' => $this->merchantCode(),
                'total_amount' => Money::decimal($payment->amount),
                'transaction_uuid' => $payment->transaction_uuid,
            ]);
        } catch (Throwable $e) {
            return new VerificationResult(VerificationResult::PENDING, error: 'eSewa could not be reached.');
        }

        $body = (array) $response->json();
        if (! $response->successful() || ($body['transaction_uuid'] ?? null) !== $payment->transaction_uuid) {
            return new VerificationResult(VerificationResult::PENDING, raw: $body, error: 'eSewa did not confirm this payment yet.');
        }

        $status = strtoupper((string) ($body['status'] ?? ''));
        $amount = Money::fromGateway($body['total_amount'] ?? null);

        return match ($status) {
            'COMPLETE' => new VerificationResult(VerificationResult::COMPLETED, $amount, (string) ($body['ref_id'] ?? ''), $body),
            'PENDING', 'AMBIGUOUS' => new VerificationResult(VerificationResult::PENDING, $amount, null, $body),
            default => VerificationResult::failed("eSewa reported the payment as {$status}.", $body),
        };
    }

    public function sign(array $fields, string $signedFieldNames): string
    {
        $message = collect(explode(',', $signedFieldNames))
            ->map(fn ($name) => $name.'='.($fields[$name] ?? ''))->implode(',');

        return base64_encode(hash_hmac('sha256', $message, (string) $this->secret(), true));
    }

    private function validSignature(array $data): bool
    {
        $names = (string) ($data['signed_field_names'] ?? '');

        return $names !== '' && is_string($data['signature'] ?? null)
            && hash_equals($this->sign($data, $names), $data['signature']);
    }

    private function decode(string $data): ?array
    {
        if ($data === '') {
            return null;
        }
        $json = json_decode((string) base64_decode($data, true), true);

        return is_array($json) ? $json : null;
    }

    private function merchantCode(): ?string
    {
        return $this->settings->get('fees_esewa_merchant_code') ?: null;
    }

    private function secret(): ?string
    {
        return $this->settings->secret('fees_esewa_secret_key');
    }
}
