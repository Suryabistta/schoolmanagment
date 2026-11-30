<?php

namespace App\Services\Fees\Gateways;

use App\Services\Fees\FeeSettings;

/** Registry of payment gateway drivers. */
class GatewayManager
{
    /** @var array<string, class-string<PaymentGateway>> */
    private array $drivers = ['esewa' => EsewaGateway::class, 'khalti' => KhaltiGateway::class];

    public function driver(string $key): ?PaymentGateway
    {
        return isset($this->drivers[$key]) ? app($this->drivers[$key]) : null;
    }

    /** A gateway parents can pay with now: switched on, configured, and not in sandbox mode on the live site. */
    public function usable(string $key): ?PaymentGateway
    {
        $driver = $this->driver($key);

        return $driver && $driver->isConfigured() && app(FeeSettings::class)->modeAllowed($key) ? $driver : null;
    }

    /** Gateways the current school can take payments with right now. @return array<string, PaymentGateway> */
    public function available(): array
    {
        return collect(array_keys($this->drivers))
            ->mapWithKeys(fn ($key) => [$key => $this->usable($key)])
            ->filter()->all();
    }
}
