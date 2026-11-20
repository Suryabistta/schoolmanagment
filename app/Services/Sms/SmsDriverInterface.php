<?php

namespace App\Services\Sms;

interface SmsDriverInterface
{
    /**
     * Send an SMS to a single 10-digit mobile number.
     *
     * @return array{success: bool, id?: string, error?: string}
     */
    public function send(string $phone, string $message): array;
}
