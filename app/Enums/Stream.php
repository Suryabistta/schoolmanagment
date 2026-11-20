<?php

namespace App\Enums;

/** Faculty / stream for NEB Grades 11–12. */
enum Stream: string
{
    case Science = 'science';
    case Management = 'management';
    case Humanities = 'humanities';
    case Education = 'education';
    case Law = 'law';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
