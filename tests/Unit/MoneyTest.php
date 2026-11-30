<?php

use App\Services\Fees\Money;

it('formats paisa with Nepali lakh grouping', function (int $paisa, string $expected) {
    expect(Money::format($paisa))->toBe($expected);
})->with([
    [0, 'रु 0.00'],
    [150000, 'रु 1,500.00'],
    [12345600, 'रु 1,23,456.00'],
    [1234567890, 'रु 1,23,45,678.90'],
    [-50000, 'रु -500.00'],
]);

it('formats decimal rupee amounts the same way as paisa', function (int|float|string|null $rupees, string $expected) {
    expect(Money::rupees($rupees))->toBe($expected);
})->with([
    'decimal column string' => ['125000.50', 'रु 1,25,000.50'],
    'float' => [125000.5, 'रु 1,25,000.50'],
    'integer' => [1500, 'रु 1,500.00'],
    'negative' => ['-2500.00', 'रु -2,500.00'],
    'null' => [null, 'रु 0.00'],
]);

it('can leave out the symbol', function () {
    expect(Money::rupees('1500.00', symbol: false))->toBe('1,500.00');
});

it('rounds headline figures to whole rupees', function (int $paisa, string $expected) {
    expect(Money::whole($paisa))->toBe($expected);
})->with([
    'lakh grouping' => [31360000, 'रु 3,13,600'],
    'rounds up from 50 paisa' => [31360050, 'रु 3,13,601'],
    'zero' => [0, 'रु 0'],
    'negative' => [-250000, 'रु -2,500'],
]);

it('writes an amount in words with Nepali lakh and crore numbering', function (int $paisa, string $expected) {
    expect(Money::inWords($paisa))->toBe($expected);
})->with([
    'lakh with paisa' => [12345650, 'Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Fifty Paisa Only'],
    'crore' => [1234567890, 'Rupees One Crore Twenty-Three Lakh Forty-Five Thousand Six Hundred Seventy-Eight and Ninety Paisa Only'],
    'round thousands' => [150000, 'Rupees One Thousand Five Hundred Only'],
    'teens' => [1500, 'Rupees Fifteen Only'],
    'exact lakh' => [10000000, 'Rupees One Lakh Only'],
    'more than 99 crore' => [100000000000, 'Rupees One Hundred Crore Only'],
    'paisa only' => [5, 'Five Paisa Only'],
    'zero' => [0, 'Rupees Zero Only'],
]);
