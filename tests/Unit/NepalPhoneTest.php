<?php

use App\Rules\NepalPhone;

it('accepts and normalises Nepali numbers', function (string $input, string $expected) {
    expect(NepalPhone::normalize($input))->toBe($expected);
})->with([
    ['9841234567', '9841234567'],
    ['+977 984-123-4567', '9841234567'],
    ['977-9801234567', '9801234567'],
    ['9612345678', '9612345678'],
    ['01-5550000', '015550000'],
    ['(061) 523456', '061523456'],
    ['+977-1-5550000', '015550000'],
]);

it('rejects numbers that are not Nepali', function (string $input) {
    expect(NepalPhone::normalize($input))->toBeNull();
})->with(['12345', '9941234567', '98412345678', 'phone', '+1 415 555 0100', '']);
