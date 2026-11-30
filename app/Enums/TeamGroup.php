<?php

namespace App\Enums;

enum TeamGroup: string
{
    case Leadership = 'leadership';
    case Teaching = 'teaching';
    case Administration = 'administration';

    public function label(): string
    {
        return match ($this) {
            self::Leadership => __('School leadership'),
            self::Teaching => __('Teaching faculty'),
            self::Administration => __('Administration & support'),
        };
    }
}
