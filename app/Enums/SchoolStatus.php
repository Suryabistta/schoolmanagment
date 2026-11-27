<?php

namespace App\Enums;

enum SchoolStatus: string
{
    case Active = 'active';
    case Trial = 'trial';
    case Suspended = 'suspended';
    /** Offboarded from the console ("Close school"): not served, and purged once its grace period ends. */
    case Closed = 'closed';

    public function label(): string
    {
        return __(ucfirst($this->value));
    }

    /**
     * Statuses the console's school form may set. Closing and reopening have their own actions,
     * which also revoke sign-ins, export the data and schedule (or cancel) the purge.
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return [self::Active, self::Trial, self::Suspended];
    }
}
