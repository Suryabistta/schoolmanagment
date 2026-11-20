<?php

namespace App\Services\Fees\Gateways;

/** Registry of payment gateway drivers. */
class GatewayManager
{
    /** @var array<string, class-string<PaymentGateway>> */
    private array $drivers = ['esewa' => EsewaGateway::class, 'khalti' => KhaltiGateway::class];

    public function driver(string $key): ?PaymentGateway
    {
        return isset($this->drivers[$key]) ? app($this->drivers[$key]) : null;
    }

    /** Gateways the current school has switched on and configured. @return array<string, PaymentGateway> */
    public function available(): array
    {
        return collect(array_keys($this->drivers))
            ->mapWithKeys(fn ($key) => [$key => $this->driver($key)])
            ->filter(fn (PaymentGateway $g) => $g->isConfigured())->all();
    }
}
