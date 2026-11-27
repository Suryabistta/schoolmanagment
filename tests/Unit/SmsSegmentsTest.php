<?php

use App\Services\Sms\SmsSegments;

it('counts SMS parts for plain GSM-7 text', function (int $length, int $expectedParts) {
    expect(SmsSegments::analyse(str_repeat('a', $length)))
        ->encoding->toBe('gsm7')
        ->length->toBe($length)
        ->segments->toBe($expectedParts);
})->with([
    'empty' => [0, 0],
    'one character' => [1, 1],
    'exactly one SMS' => [160, 1],
    'one over' => [161, 2],
    'two full parts' => [306, 2],
    'into a third part' => [307, 3],
]);

it('counts characters from the GSM extension table as two', function () {
    expect(SmsSegments::analyse(str_repeat('a', 158).'€'))->length->toBe(160)->segments->toBe(1)
        ->and(SmsSegments::analyse(str_repeat('a', 159).'{'))->length->toBe(161)->segments->toBe(2);
});

it('counts Nepali text as Unicode with 70 characters in one SMS and 67 per part', function (string $message, int $expectedLength, int $expectedParts) {
    expect(SmsSegments::analyse($message))
        ->encoding->toBe('unicode')
        ->length->toBe($expectedLength)
        ->segments->toBe($expectedParts);
})->with([
    'short Nepali notice' => ['भोलि विद्यालय बन्द रहनेछ।', 25, 1],
    'exactly one SMS' => [str_repeat('क', 70), 70, 1],
    'one over' => [str_repeat('क', 71), 71, 2],
    'two full parts' => [str_repeat('क', 134), 134, 2],
    'into a third part' => [str_repeat('क', 135), 135, 3],
]);

it('switches the whole message to Unicode for one non-GSM character', function () {
    expect(SmsSegments::analyse(str_repeat('a', 100).'ā'))->encoding->toBe('unicode')->length->toBe(101)->segments->toBe(2);
});

it('counts an emoji as two Unicode characters', function () {
    expect(SmsSegments::analyse('Hi 👋'))->encoding->toBe('unicode')->length->toBe(5);
});
