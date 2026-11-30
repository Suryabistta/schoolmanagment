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
            self::About => __('About Us'),
            self::Academic => __('Academics'),
            self::Admission => __('Admissions'),
            self::Policy => __('School policy'),
            self::General => __('General page'),
        };
    }
}
