<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Aakash SMS Gateway (Nepal).
 * API Documentation: https://aakashsms.com
 */
class AakashSmsDriver implements SmsDriverInterface
{
    public function __construct(
        protected ?string $authToken = null,
    ) {
        $this->authToken ??= app(SmsSettings::class)->secret('aakash_auth_token') ?: config('services.aakash_sms.token');
    }

    public function isConfigured(): bool
    {
        return filled($this->authToken);
    }

    public function send(string $phone, string $message): array
    {
        if (empty($this->authToken)) {
            return ['success' => false, 'error' => 'Aakash SMS auth token not configured.'];
        }

        try {
            $response = Http::asJson()->connectTimeout(5)->timeout(10)->post('https://aakashsms.com/admin/public/sms/v3/send', [
                'auth_token' => $this->authToken,
                'to' => $phone,
                'text' => $message,
            ]);

            if ($response->successful() && ! $response->json('error')) {
                return ['success' => true, 'id' => (string) ($response->json('data.message_id') ?? 'sent')];
            }

            return ['success' => false, 'error' => $response->json('message') ?? $response->body()];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
