<?php

namespace App\Enums;

enum SchoolStatus: string
{
    case Active = 'active';
    case Trial = 'trial';
    case Suspended = 'suspended';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }
}
