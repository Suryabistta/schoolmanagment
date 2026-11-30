<?php

use App\Support\Totp;

/** RFC 6238 appendix B: the SHA1 seed "12345678901234567890" (ASCII), base32-encoded. */
const RFC_6238_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

it('matches the RFC 6238 SHA1 test vectors', function (int $time, string $expected) {
    expect(Totp::code(RFC_6238_SECRET, Totp::timeStep($time), 8))->toBe($expected);
})->with([
    [59, '94287082'],
    [1111111109, '07081804'],
    [1111111111, '14050471'],
    [1234567890, '89005924'],
    [2000000000, '69279037'],
    [20000000000, '65353130'],
]);

it('gives 6-digit codes, the last six digits of the RFC values', function () {
    expect(Totp::code(RFC_6238_SECRET, Totp::timeStep(1111111109)))->toBe('081804');
});

it('accepts a code from the current step and one step either side', function (int $offset) {
    $code = Totp::code(RFC_6238_SECRET, Totp::timeStep(1234567890) + $offset);

    expect(Totp::verify(RFC_6238_SECRET, $code, timestamp: 1234567890))->toBe(Totp::timeStep(1234567890) + $offset);
})->with(['previous step' => -1, 'current step' => 0, 'next step' => 1]);

it('rejects a code from two steps away', function () {
    $code = Totp::code(RFC_6238_SECRET, Totp::timeStep(1234567890) - 2);

    expect(Totp::verify(RFC_6238_SECRET, $code, timestamp: 1234567890))->toBeNull();
});

it('refuses a code whose time step was already used', function () {
    $step = Totp::timeStep(1234567890);
    $code = Totp::code(RFC_6238_SECRET, $step);

    expect(Totp::verify(RFC_6238_SECRET, $code, usedStep: $step, timestamp: 1234567890))->toBeNull()
        ->and(Totp::verify(RFC_6238_SECRET, $code, usedStep: $step - 1, timestamp: 1234567890))->toBe($step);
});

it('ignores spaces in a typed code and rejects malformed ones', function () {
    $code = Totp::code(RFC_6238_SECRET, Totp::timeStep(1234567890));

    expect(Totp::verify(RFC_6238_SECRET, substr($code, 0, 3).' '.substr($code, 3), timestamp: 1234567890))->not->toBeNull()
        ->and(Totp::verify(RFC_6238_SECRET, 'abcdef', timestamp: 1234567890))->toBeNull()
        ->and(Totp::verify(RFC_6238_SECRET, $code.'0', timestamp: 1234567890))->toBeNull();
});

it('encodes and decodes base32 secrets', function () {
    expect(Totp::base32Encode('12345678901234567890'))->toBe(RFC_6238_SECRET)
        ->and(Totp::base32Decode(strtolower(chunk_split(RFC_6238_SECRET, 4, ' '))))->toBe('12345678901234567890');
});

it('generates 160-bit base32 secrets', function () {
    expect(Totp::generateSecret())->toMatch('/^[A-Z2-7]{32}$/');
});

it('builds the otpauth link authenticator apps scan', function () {
    expect(Totp::provisioningUri('JBSWY3DPEHPK3PXP', 'owner@example.com', 'School Platform'))
        ->toBe('otpauth://totp/School%20Platform:owner%40example.com?secret=JBSWY3DPEHPK3PXP&issuer=School%20Platform&algorithm=SHA1&digits=6&period=30');
});
