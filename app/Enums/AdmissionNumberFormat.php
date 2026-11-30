<?php

namespace App\Enums;

/**
 * How StudentService numbers a new student when no admission number is typed (setting
 * "admission_number_format"). Random numbers cannot be guessed from a neighbour's, which matters
 * because the public fee lookup and the student app sign-in start from an admission number.
 */
enum AdmissionNumberFormat: string
{
    /** BS year + per-school sequence: 2083-0001, 2083-0002, … */
    case Sequential = 'sequential';
    /** BS year + 6 characters without look-alikes (no 0/O, 1/I/L): 2083-K7M4QX. */
    case Random = 'random';

    public function label(): string
    {
        return match ($this) {
            self::Sequential => __('In order (2083-0001, 2083-0002, …)'),
            self::Random => __('Random, hard to guess (2083-K7M4QX)'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
