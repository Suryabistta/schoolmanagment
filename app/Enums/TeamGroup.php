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
            self::Leadership => 'School leadership',
            self::Teaching => 'Teaching faculty',
            self::Administration => 'Administration & support',
        };
    }
}
