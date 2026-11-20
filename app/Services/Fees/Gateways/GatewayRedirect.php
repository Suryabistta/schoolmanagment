<?php

namespace App\Services\Fees\Gateways;

/** Where to send the payer: a plain redirect (GET) or an auto-submitted form (POST). */
final class GatewayRedirect
{
    /** @param  array<string, string>  $fields */
    public function __construct(public readonly string $url, public readonly string $method = 'GET', public readonly array $fields = []) {}
}
