<?php

namespace App\Services\Sms;

/**
 * How many SMS parts (credits) one message takes, the way Nepali gateways bill it.
 *
 * - GSM-7: only characters from the GSM 03.38 alphabet (plain English text). 160 characters fit in one
 *   SMS; a longer message is split into parts of 153. Characters from the extension table (^ { } \ [ ~ ] | €)
 *   take two places.
 * - Unicode (UCS-2): any other character, including all Nepali (Devanagari) text. 70 characters fit in one
 *   SMS; a longer message is split into parts of 67. Emoji take two places.
 *
 * The compose page counts live with the same character tables (passed to it from this class).
 */
final class SmsSegments
{
    public const GSM7_SINGLE = 160;

    public const GSM7_PART = 153;

    public const UNICODE_SINGLE = 70;

    public const UNICODE_PART = 67;

    /** GSM 03.38 basic character set (the escape character itself excluded). */
    public const GSM7_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    /** GSM 03.38 extension table: each character costs two places. */
    public const GSM7_EXTENDED = "^{}\\[~]|€\f";

    /**
     * @return array{encoding: 'gsm7'|'unicode', length: int, segments: int, per_segment: int}
     */
    public static function analyse(string $message): array
    {
        $characters = mb_str_split($message);
        $basic = array_flip(mb_str_split(self::GSM7_BASIC));
        $extended = array_flip(mb_str_split(self::GSM7_EXTENDED));

        $septets = 0;
        foreach ($characters as $character) {
            if (isset($basic[$character])) {
                $septets++;
            } elseif (isset($extended[$character])) {
                $septets += 2;
            } else {
                $units = intdiv(strlen((string) mb_convert_encoding($message, 'UTF-16BE', 'UTF-8')), 2);

                return self::result('unicode', $units, self::UNICODE_SINGLE, self::UNICODE_PART);
            }
        }

        return self::result('gsm7', $septets, self::GSM7_SINGLE, self::GSM7_PART);
    }

    /** SMS parts the message takes (0 for an empty message). */
    public static function count(string $message): int
    {
        return self::analyse($message)['segments'];
    }

    /**
     * @return array{encoding: 'gsm7'|'unicode', length: int, segments: int, per_segment: int}
     */
    private static function result(string $encoding, int $length, int $single, int $part): array
    {
        $segments = match (true) {
            $length === 0 => 0,
            $length <= $single => 1,
            default => (int) ceil($length / $part),
        };

        return [
            'encoding' => $encoding,
            'length' => $length,
            'segments' => $segments,
            'per_segment' => $segments > 1 ? $part : $single,
        ];
    }
}
