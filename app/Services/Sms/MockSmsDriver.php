<?php

namespace App\Services\Sms;

/**
 * Stand-in used when a school has not chosen a real gateway. Outside production it records messages
 * in memory (for tests and local development) and reports them as sent. In production it refuses:
 * nothing is "sent", so the SMS log never claims a parent was told when they were not.
 * Phone numbers and message text are never written to the application log.
 */
class MockSmsDriver implements SmsDriverInterface
{
    public const NOT_CONFIGURED = 'No SMS gateway is configured, so this message was not sent.';

    /** @var list<array{phone: string, message: string}> */
    public static array $sentMessages = [];

    public function send(string $phone, string $message): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'skipped' => true, 'error' => self::NOT_CONFIGURED];
        }

        self::$sentMessages[] = [
            'phone' => $phone,
            'message' => $message,
        ];

        return [
            'success' => true,
            'id' => 'mock_'.uniqid(),
        ];
    }

    public function isConfigured(): bool
    {
        return ! app()->isProduction();
    }

    public static function flush(): void
    {
        self::$sentMessages = [];
    }
}
