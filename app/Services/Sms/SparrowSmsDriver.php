<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sparrow SMS Gateway (Nepal).
 * API Documentation: https://sparrowsms.com
 */
class SparrowSmsDriver implements SmsDriverInterface
{
    public function __construct(
        protected ?string $token = null,
        protected ?string $identity = null,
    ) {
        $this->token ??= setting('sparrow_token') ?: config('services.sparrow_sms.token');
        $this->identity ??= setting('sparrow_identity') ?: config('services.sparrow_sms.identity', 'TheAlert');
    }

    public function send(string $phone, string $message): array
    {
        if (empty($this->token)) {
            return ['success' => false, 'error' => 'Sparrow SMS token not configured.'];
        }

        try {
            $response = Http::asForm()->timeout(10)->post('http://api.sparrowsms.com/v2/sms/', [
                'token' => $this->token,
                'from' => $this->identity,
                'to' => $phone,
                'text' => $message,
            ]);

            if ($response->successful() && ($response->json('response_code') == 200 || str_contains($response->body(), 'Success'))) {
                return ['success' => true, 'id' => (string) ($response->json('response') ?? $response->body())];
            }

            return ['success' => false, 'error' => $response->json('response') ?? $response->body()];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
