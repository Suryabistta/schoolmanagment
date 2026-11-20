<?php

namespace App\Enums;

enum Role: string
{
    // Platform level (users.school_id is null)
    case PlatformOwner = 'platform_owner';

    // School level
    case SchoolAdmin = 'school_admin';
    case Editor = 'editor';
    case Teacher = 'teacher';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::PlatformOwner => 'Platform owner',
            self::SchoolAdmin => 'School admin',
            self::Editor => 'Content editor',
            self::Teacher => 'Teacher',
            self::Accountant => 'Accountant',
        };
    }

    /** One-line summary for the users admin form. */
    public function description(): string
    {
        return match ($this) {
            self::PlatformOwner => 'Runs the platform console.',
            self::SchoolAdmin => 'Everything, including users, settings, students and staff.',
            self::Editor => 'Website content: news, notices, events, gallery and pages.',
            self::Teacher => 'Their own class sections (students, and attendance/exams when enabled).',
            self::Accountant => 'Student list (read-only) and fees when enabled.',
        };
    }

    public function isPlatform(): bool
    {
        return $this === self::PlatformOwner;
    }

    /** Roles that may edit website content (CMS). */
    public function managesContent(): bool
    {
        return in_array($this, [self::SchoolAdmin, self::Editor], true);
    }

    /** @return list<self> */
    public static function schoolRoles(): array
    {
        return [self::SchoolAdmin, self::Editor, self::Teacher, self::Accountant];
    }
}
