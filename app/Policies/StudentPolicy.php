<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Services\SchoolManagement\Roster;

/**
 * Students: school admins manage; teachers see students in their sections (see Roster);
 * accountants see all students read-only. Sensitive fields are behind "view-student-details".
 */
class StudentPolicy
{
    public function __construct(private Roster $roster) {}

    public function viewAny(User $user): bool
    {
        return $user->can('view-students');
    }

    public function view(User $user, Student $student): bool
    {
        return $user->can('view-students') && $this->roster->canViewStudent($user, $student);
    }

    public function create(User $user): bool
    {
        return $user->can('manage-students');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('manage-students');
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->can('manage-students');
    }

    public function export(User $user): bool
    {
        return $user->can('manage-students');
    }
}
