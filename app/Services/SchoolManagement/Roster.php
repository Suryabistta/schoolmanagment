<?php

namespace App\Services\SchoolManagement;

use App\Enums\Role;
use App\Enums\StaffStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one place other modules (attendance, exams, fees, timetable …) ask
 * "which year is it, which sections may this user work with, who is in this section?".
 *
 * Access model:
 *  - School admins and accountants see every section and student.
 *  - Teachers see the sections they teach. Out of the box that is the sections where
 *    their linked staff record is the class teacher; other modules can widen it with
 *    Roster::resolveSectionsUsing() (e.g. timetable adds subject-teacher sections).
 *  - Everyone else sees nothing.
 *
 * Everything is tenant-scoped through BelongsToSchool; no method crosses schools.
 */
class Roster
{
    /** @var list<Closure(User, ?AcademicYear): iterable<int>> */
    private static array $sectionResolvers = [];

    /**
     * Register an extra source of "sections this teacher teaches", e.g. from the timetable:
     *   Roster::resolveSectionsUsing(fn (User $u, ?AcademicYear $y) => TimetableSlot::where(...)->pluck('section_id'));
     * Call it from a service provider's boot().
     */
    public static function resolveSectionsUsing(Closure $resolver): void
    {
        self::$sectionResolvers[] = $resolver;
    }

    /** Test helper: forget registered resolvers. */
    public static function flushResolvers(): void
    {
        self::$sectionResolvers = [];
    }

    /** The school's current academic year, or null if none is marked current. */
    public function currentYear(): ?AcademicYear
    {
        return AcademicYear::current()->first();
    }

    /** The given year, or the current one. */
    public function year(?AcademicYear $year = null): ?AcademicYear
    {
        return $year ?? $this->currentYear();
    }

    /** Admins and accountants are not limited to particular sections. */
    public function seesAllSections(User $user): bool
    {
        return $user->is_active && $user->hasRole(Role::SchoolAdmin, Role::Accountant);
    }

    /**
     * IDs of sections the user may work with; null means "all sections".
     *
     * @return list<int>|null
     */
    public function sectionIdsFor(User $user, ?AcademicYear $year = null): ?array
    {
        if ($this->seesAllSections($user)) {
            return null;
        }
        if (! $user->is_active || ! $user->hasRole(Role::Teacher)) {
            return [];
        }

        $ids = Section::whereHas('classTeacher', fn ($q) => $q
            ->where('user_id', $user->id)
            ->where('status', '!=', StaffStatus::Left->value))
            ->pluck('id');

        $year = $this->year($year);
        foreach (self::$sectionResolvers as $resolver) {
            $ids = $ids->merge(collect($resolver($user, $year)));
        }

        return $ids->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Sections the user may work with, ordered by class then section name, with schoolClass loaded.
     *
     * @return Collection<int, Section>
     */
    public function sectionsFor(User $user, ?AcademicYear $year = null): Collection
    {
        $ids = $this->sectionIdsFor($user, $year);

        return Section::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('sections.id', $ids))
            ->join('school_classes', 'school_classes.id', '=', 'sections.school_class_id')
            ->orderBy('school_classes.sort_order')->orderBy('school_classes.name')->orderBy('sections.name')
            ->select('sections.*')
            ->with('schoolClass')
            ->get();
    }

    public function canAccessSection(User $user, Section $section, ?AcademicYear $year = null): bool
    {
        $ids = $this->sectionIdsFor($user, $year);

        return $ids === null || in_array($section->id, $ids, true);
    }

    /**
     * Enrollments of a section in a year (default: current), ordered by roll number,
     * with student loaded. Only active students unless $includeInactive.
     *
     * @return Collection<int, Enrollment>
     */
    public function enrollmentsIn(Section $section, ?AcademicYear $year = null, bool $includeInactive = false): Collection
    {
        $year = $this->year($year);
        if (! $year) {
            return collect();
        }

        return Enrollment::where('section_id', $section->id)->inYear($year)
            ->whereHas('student', fn ($q) => $includeInactive ? $q : $q->where('status', StudentStatus::Active->value))
            ->with('student')
            ->byRoll()->get();
    }

    /**
     * Students of a section in a year (default: current), ordered by roll number.
     * Each student has its "enrollment" relation set (roll_no, section, year).
     *
     * @return Collection<int, Student>
     */
    public function studentsIn(Section $section, ?AcademicYear $year = null, bool $includeInactive = false): Collection
    {
        return $this->enrollmentsIn($section, $year, $includeInactive)
            ->map(fn (Enrollment $e) => $e->student->setRelation('enrollment', $e));
    }

    /**
     * Students the user may see. Admins/accountants: all. Teachers: students enrolled in their
     * sections in the given (default: current) year.
     *
     * @return Builder<Student>
     */
    public function visibleStudents(User $user, ?AcademicYear $year = null): Builder
    {
        $ids = $this->sectionIdsFor($user, $year);
        if ($ids === null) {
            return Student::query();
        }

        $year = $this->year($year);

        return Student::query()->whereHas('enrollments', fn ($q) => $q
            ->whereIn('section_id', $ids)
            ->where('academic_year_id', $year?->id ?? 0));
    }

    public function canViewStudent(User $user, Student $student): bool
    {
        return $this->seesAllSections($user)
            || $this->visibleStudents($user)->whereKey($student->id)->exists();
    }
}
