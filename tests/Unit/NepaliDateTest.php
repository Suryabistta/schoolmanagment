<?php

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use App\Support\NepaliDate;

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

/** Walks the exported month lengths from the anchor, the way resources/js/bs-date.js does. */
function bsFromCalendarTable(array $calendar, string $ad): string
{
    $days = (int) Carbon\Carbon::parse($calendar['anchor'])->diffInDays(Carbon\Carbon::parse($ad));
    foreach ($calendar['months'] as $offset => $lengths) {
        foreach ($lengths as $index => $length) {
            if ($days < $length) {
                return sprintf('%04d-%02d-%02d', $calendar['firstYear'] + $offset, $index + 1, $days + 1);
            }
            $days -= $length;
        }
    }

    return 'out of range';
}

it('exports month lengths that give the same BS dates as the conversion library', function (string $ad) {
    $calendar = NepaliDate::calendar();

    expect(bsFromCalendarTable($calendar, $ad))->toBe(NepaliDate::bs(Carbon\Carbon::parse($ad), 'Y-m-d'));
})->with(['2026-11-27', '2024-02-29', '2023-04-14', '1996-04-22', '1944-01-01', '2033-12-31']);

it('offers in the date picker only days the library can show in BS', function () {
    $min = Carbon\Carbon::parse(NepaliDate::PICKER_MIN);
    $max = Carbon\Carbon::parse(NepaliDate::PICKER_MAX);

    expect(NepaliDate::bs($min))->not->toBeNull()
        ->and(NepaliDate::bs($max))->not->toBeNull()
        ->and(NepaliDate::bs($min->copy()->subDay()))->toBeNull()
        ->and(NepaliDate::bs($max->copy()->addDay()))->toBeNull();
});
