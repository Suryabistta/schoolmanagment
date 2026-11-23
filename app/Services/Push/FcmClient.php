<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Firebase Cloud Messaging HTTP v1 client: signs a service-account JWT with openssl,
 * swaps it for an OAuth token (cached ~50 minutes) and sends one message to a topic.
 */
class FcmClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isConfigured(): bool
    {
        $path = config('services.fcm.credentials');

        return $path && is_readable($path);
    }

    /**
     * @param  array<string, string>  $data  string values only (FCM requirement); used by the app to open the right screen
     *
     * @throws RuntimeException when FCM rejects the message
     */
    public function sendToTopic(string $topic, string $title, string $body, array $data = [], ?string $imageUrl = null): void
    {
        $credentials = $this->credentials();

        $response = Http::withToken($this->accessToken($credentials))
            ->timeout(10)
            ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                'message' => [
                    'topic' => $topic,
                    // The image shows in the expanded notification on Android and iOS (needs an https URL).
                    'notification' => array_filter(['title' => $title, 'body' => $body, 'image' => $imageUrl]),
                    'data' => array_map('strval', $data),
                    'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'school_updates']],
                    'apns' => array_filter([
                        'payload' => ['aps' => array_filter(['sound' => 'default', 'mutable-content' => $imageUrl ? 1 : null])],
                        'fcm_options' => $imageUrl ? ['image' => $imageUrl] : null,
                    ]),
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Firebase rejected the message: '.($response->json('error.message') ?? 'HTTP '.$response->status()));
        }
    }

    private function credentials(): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Push notifications are not set up on the server (FCM_CREDENTIALS).');
        }

        $json = json_decode((string) file_get_contents(config('services.fcm.credentials')), true);
        if (! isset($json['project_id'], $json['client_email'], $json['private_key'])) {
            throw new RuntimeException('The Firebase credentials file is not a service-account key.');
        }

        return $json;
    }

    private function accessToken(array $credentials): string
    {
        return Cache::remember('fcm:token:'.md5($credentials['client_email']), 3000, function () use ($credentials) {
            $tokenUri = $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $now = time();
            $segments = [
                self::b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                self::b64(json_encode([
                    'iss' => $credentials['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $tokenUri,
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];

            if (! openssl_sign(implode('.', $segments), $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Could not sign the Firebase token request; check the private key.');
            }
            $segments[] = self::b64($signature);

            $response = Http::asForm()->timeout(10)->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ]);

            return $response->json('access_token') ?? throw new RuntimeException('Google refused the Firebase credentials.');
        });
    }

    private static function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
