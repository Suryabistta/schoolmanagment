<?php

namespace App\Enums;

enum AchievementCategory: string
{
    case Academic = 'academic';
    case See = 'see';
    case Sports = 'sports';
    case Competition = 'competition';
    case Cultural = 'cultural';
    case Award = 'award';
    case Recognition = 'recognition';

    public function label(): string
    {
        return match ($this) {
            self::Academic => 'Academic',
            self::See => 'SEE results',
            self::Sports => 'Sports',
            self::Competition => 'Competitions',
            self::Cultural => 'Cultural',
            self::Award => 'School awards',
            self::Recognition => 'Recognition',
        };
    }
}
