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

    /** Privacy Act access request: everything held about one student (school admins, who see the details anyway). */
    public function exportData(User $user, Student $student): bool
    {
        return $user->can('manage-students') && $user->can('view-student-details');
    }

    /** Privacy Act erasure of a former student's personal data. */
    public function erase(User $user, Student $student): bool
    {
        return $user->can('manage-students') && $user->can('view-student-details');
    }
}
