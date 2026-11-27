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
            self::Academic => __('Academic'),
            self::See => __('SEE results'),
            self::Sports => __('Sports'),
            self::Competition => __('Competitions'),
            self::Cultural => __('Cultural'),
            self::Award => __('School awards'),
            self::Recognition => __('Recognition'),
        };
    }
}
