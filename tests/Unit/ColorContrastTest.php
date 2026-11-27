<?php

use App\Support\ColorContrast;

it('measures contrast against white the WCAG way', function (string $colour, float $ratio) {
    expect(round(ColorContrast::ratio($colour), 2))->toBe($ratio);
})->with([
    'black' => ['#000000', 21.0],
    'white' => ['#FFFFFF', 1.0],
    'default link blue' => ['#2563EB', 5.17],
    'mid grey' => ['#777777', 4.48],
]);

it('leaves a colour that is already readable with white text alone', function () {
    expect(ColorContrast::darkenForWhiteText('#15365b'))->toBe('#15365B');
});

it('darkens a light colour just enough for white text, keeping its hue', function () {
    $darker = ColorContrast::darkenForWhiteText('#FFD700');

    expect(ColorContrast::ratio($darker))->toBeGreaterThanOrEqual(4.5)
        ->and(ColorContrast::ratio($darker))->toBeLessThan(4.8)
        ->and(hexdec(substr($darker, 5, 2)))->toBe(0); // gold stays red + green, no blue
});
