<?php

namespace App\Enums;

/**
 * Compulsory subjects are taken by every student of the class. Elective (optional) subjects
 * only by the students who chose them (elective_choices), e.g. Optional Mathematics or a
 * Grade 11–12 stream subject (docs/07-EXAMS.md).
 */
enum SubjectKind: string
{
    case Compulsory = 'compulsory';
    case Elective = 'elective';

    public function label(): string
    {
        return match ($this) {
            self::Compulsory => __('Compulsory'),
            self::Elective => __('Elective (optional)'),
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
