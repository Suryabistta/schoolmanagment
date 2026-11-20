<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Mock SMS Driver for automated tests and development.
 */
class MockSmsDriver implements SmsDriverInterface
{
    /** @var list<array{phone: string, message: string}> */
    public static array $sentMessages = [];

    public function send(string $phone, string $message): array
    {
        self::$sentMessages[] = [
            'phone' => $phone,
            'message' => $message,
        ];

        Log::info("Mock SMS sent to {$phone}: {$message}");

        return [
            'success' => true,
            'id' => 'mock_'.uniqid(),
        ];
    }

    public static function flush(): void
    {
        self::$sentMessages = [];
    }
}
