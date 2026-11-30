<?php

namespace App\Enums;

/** A parent's answer to a permission slip, for one child. */
enum SlipDecision: string
{
    case Allow = 'allow';
    case Decline = 'decline';

    public function label(): string
    {
        return match ($this) {
            self::Allow => __('Allowed'),
            self::Decline => __('Declined'),
        };
    }
}
