<?php

namespace App\Services\Exams;

use App\Enums\Role;
use App\Enums\StaffStatus;
use App\Models\AcademicYear;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Who may enter which marks. Admins: everything. Teachers: only the (subject, section) pairs
 * assigned to their linked, not-left staff record for the year. Everyone else: nothing.
 */
class ExamAccess
{
    public function isAdmin(User $user): bool
    {
        return $user->is_active && $user->isSchoolAdmin();
    }

    /**
     * Assigned (subject_id, section_id) pairs for a teacher; null means "all" (admin).
     *
     * @return Collection<int, SubjectTeacher>|null
     */
    public function assignmentsFor(User $user, AcademicYear $year): ?Collection
    {
        if ($this->isAdmin($user)) {
            return null;
        }
        if (! $user->is_active || ! $user->hasRole(Role::Teacher)) {
            return new EloquentCollection;
        }

        return SubjectTeacher::where('academic_year_id', $year->id)
            ->whereHas('staff', fn ($q) => $q->where('user_id', $user->id)->where('status', '!=', StaffStatus::Left->value))
            ->get();
    }

    public function canEnter(User $user, AcademicYear $year, Subject $subject, int $sectionId): bool
    {
        $assignments = $this->assignmentsFor($user, $year);

        return $assignments === null
            || $assignments->contains(fn (SubjectTeacher $a) => $a->subject_id === $subject->id && $a->section_id === $sectionId);
    }
}
