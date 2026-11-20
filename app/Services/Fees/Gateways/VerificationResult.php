<?php

namespace App\Services\Fees\Gateways;

final class VerificationResult
{
    public const COMPLETED = 'completed';

    public const PENDING = 'pending';

    public const FAILED = 'failed';

    /** @param  ?int  $amount  paisa confirmed by the gateway */
    public function __construct(
        public readonly string $status,
        public readonly ?int $amount = null,
        public readonly ?string $transactionId = null,
        public readonly array $raw = [],
        public readonly ?string $error = null,
    ) {}

    public static function failed(string $error, array $raw = []): self
    {
        return new self(self::FAILED, raw: $raw, error: $error);
    }
}
