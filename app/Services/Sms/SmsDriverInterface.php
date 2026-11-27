<?php

namespace App\Services\Sms;

interface SmsDriverInterface
{
    /**
     * Send an SMS to a single 10-digit mobile number.
     * "skipped" means nothing was sent because no real gateway is set up.
     *
     * @return array{success: bool, id?: string, error?: string, skipped?: bool}
     */
    public function send(string $phone, string $message): array;

    /** True when this driver can actually deliver (credentials present; the mock driver only outside production). */
    public function isConfigured(): bool;
}
