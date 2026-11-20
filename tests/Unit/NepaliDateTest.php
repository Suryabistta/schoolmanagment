<?php

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;

// Reference dates: Nepali New Year (1 Baisakh) for recent BS years.
it('converts AD dates to Bikram Sambat correctly', function (string $ad, string $bs) {
    expect(LaravelNepaliDate::from($ad)->toNepaliDate())->toBe($bs);
})->with([
    ['2023-04-14', '2080-01-01'],
    ['2024-04-13', '2081-01-01'],
    ['2025-04-14', '2082-01-01'],
    ['1996-04-22', '2053-01-10'],
]);

it('converts Bikram Sambat dates back to AD', function () {
    expect(LaravelNepaliDate::from('2081-01-01')->toEnglishDate())->toBe('2024-04-13');
});
