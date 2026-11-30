<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * What the app sees of a request that reached it from $remoteAddr carrying forwarded headers
 * for visitor 203.0.113.7 over HTTPS, with a different host and port.
 *
 * @return array{ip: string, secure: bool, host: string, port: int}
 */
function requestSeenFrom(string $remoteAddr): array
{
    Route::get('_proxy-probe', fn (Request $request) => [
        'ip' => $request->ip(), 'secure' => $request->isSecure(), 'host' => $request->getHost(), 'port' => (int) $request->getPort(),
    ]);

    return test()->withServerVariables(['REMOTE_ADDR' => $remoteAddr])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'other.localhost', 'X-Forwarded-Port' => '8443'])
        ->get('http://test.localhost/_proxy-probe')
        ->assertOk()
        ->json();
}

it('ignores forwarded headers when no proxy is trusted', function () {
    config(['trustedproxy.proxies' => null]);

    expect(requestSeenFrom('10.0.0.5'))->toBe(['ip' => '10.0.0.5', 'secure' => false, 'host' => 'test.localhost', 'port' => 80]);
});

it('takes the visitor IP and HTTPS from a trusted proxy, but not its host or port', function () {
    config(['trustedproxy.proxies' => ['10.0.0.0/8']]);

    expect(requestSeenFrom('10.0.0.5'))->toBe(['ip' => '203.0.113.7', 'secure' => true, 'host' => 'test.localhost', 'port' => 443]);
});

it('ignores forwarded headers from an address outside the trusted proxies', function () {
    config(['trustedproxy.proxies' => ['10.0.0.0/8']]);

    expect(requestSeenFrom('192.0.2.10'))->toBe(['ip' => '192.0.2.10', 'secure' => false, 'host' => 'test.localhost', 'port' => 80]);
});

it('reads the trusted proxies from TRUSTED_PROXIES', function (string $value, array|string|null $expected) {
    $_SERVER['TRUSTED_PROXIES'] = $value;

    try {
        expect((require config_path('trustedproxy.php'))['proxies'])->toBe($expected);
    } finally {
        unset($_SERVER['TRUSTED_PROXIES']);
    }
})->with([
    'empty trusts none' => ['', null],
    'star trusts the connecting address' => ['*', '*'],
    'comma-separated ranges' => ['173.245.48.0/20, 2400:cb00::/32', ['173.245.48.0/20', '2400:cb00::/32']],
    'blank entries dropped' => [' 10.0.0.1 ,, ', ['10.0.0.1']],
]);
