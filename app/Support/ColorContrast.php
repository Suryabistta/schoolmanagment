<?php

namespace App\Support;

/**
 * WCAG 2 contrast between #RRGGBB colours. The school's primary colour is the background of white
 * text (buttons, the admin sidebar, the website header) and its link colour is text on white, so both
 * must reach AA for normal text (4.5:1) against white.
 */
final class ColorContrast
{
    public const AA_NORMAL_TEXT = 4.5;

    /** Relative luminance (0 = black, 1 = white). */
    public static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $channel): float {
            $c = $channel / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::channels($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** Contrast ratio from 1 (none) to 21 (black on white). */
    public static function ratio(string $hex, string $against = '#FFFFFF'): float
    {
        $a = self::luminance($hex);
        $b = self::luminance($against);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    public static function readableWithWhite(string $hex): bool
    {
        return self::ratio($hex) >= self::AA_NORMAL_TEXT;
    }

    /**
     * The same colour made just dark enough for white text (hue kept: every channel is scaled down
     * together). A colour that already passes comes back unchanged, upper-cased.
     */
    public static function darkenForWhiteText(string $hex): string
    {
        $channels = self::channels($hex);
        $colour = self::hex($channels);

        for ($factor = 1.0; $factor > 0 && ! self::readableWithWhite($colour); $factor -= 0.01) {
            $colour = self::hex(array_map(fn (int $c) => (int) floor($c * $factor), $channels));
        }

        return $colour;
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function channels(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** @param  array{0: int, 1: int, 2: int}  $channels */
    private static function hex(array $channels): string
    {
        return '#'.strtoupper(implode('', array_map(fn (int $c) => str_pad(dechex(max(0, min(255, $c))), 2, '0', STR_PAD_LEFT), $channels)));
    }
}
