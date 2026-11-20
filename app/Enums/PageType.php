<?php

namespace App\Enums;

enum PageType: string
{
    case About = 'about';
    case Academic = 'academic';
    case Admission = 'admission';
    case Policy = 'policy';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::About => 'About Us',
            self::Academic => 'Academics',
            self::Admission => 'Admissions',
            self::Policy => 'School policy',
            self::General => 'General page',
        };
    }
}
