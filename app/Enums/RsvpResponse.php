<?php

namespace App\Enums;

/** A parent's reply to an event. */
enum RsvpResponse: string
{
    case Going = 'going';
    case Maybe = 'maybe';
    case NotGoing = 'not_going';

    public function label(): string
    {
        return match ($this) {
            self::Going => __('Going'),
            self::Maybe => __('Maybe'),
            self::NotGoing => __('Not going'),
        };
    }

    /** Going and Maybe say how many people may come; Not going has no head count. */
    public function countsPeople(): bool
    {
        return $this !== self::NotGoing;
    }
}
