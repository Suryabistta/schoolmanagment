<?php

namespace App\Services\Sms;

use App\Enums\Role;
use App\Enums\StaffStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\SchoolManagement\Roster;
use Illuminate\Database\Eloquent\Collection;

/**
 * Who an SMS broadcast goes to. Guardian broadcasts reach each active student's primary guardian
 * (or first guardian when none is marked primary); SmsService then removes repeated numbers.
 */
class SmsRecipients
{
    public function __construct(private Roster $roster) {}

    /**
     * Sections where the user is the class teacher (through their linked staff record). Class teachers
     * may message the guardians of these sections; subject teachers may not.
     *
     * @return list<int>
     */
    public function classTeacherSectionIds(User $user): array
    {
        if (! $user->is_active || ! $user->hasRole(Role::Teacher)) {
            return [];
        }

        return Section::whereHas('classTeacher', fn ($query) => $query
            ->where('user_id', $user->id)
            ->where('status', '!=', StaffStatus::Left->value))
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Guardians of the current year's active students: the whole school, one class (all its sections)
     * or a list of sections.
     *
     * @param  list<int>|null  $sectionIds
     * @return list<array{phone: string, name: ?string, type: string}>
     */
    public function guardians(?int $classId = null, ?array $sectionIds = null): array
    {
        return $this->reachableEnrollments($classId, $sectionIds)
            ->map(fn (Enrollment $enrollment) => $this->guardianRow($enrollment->student->guardians->first()))
            ->values()
            ->all();
    }

    /**
     * The same guardians as guardians(), each with the class and section of the student they are reached through,
     * so the app's composer can count every group's numbers with one query.
     *
     * @param  list<int>|null  $sectionIds
     * @return list<array{phone: string, name: ?string, type: string, class_id: int, section_id: int}>
     */
    public function guardiansWithSection(?array $sectionIds = null): array
    {
        return $this->reachableEnrollments(null, $sectionIds)
            ->map(fn (Enrollment $enrollment) => [
                ...$this->guardianRow($enrollment->student->guardians->first()),
                'class_id' => (int) $enrollment->school_class_id,
                'section_id' => (int) $enrollment->section_id,
            ])
            ->values()
            ->all();
    }

    /**
     * This year's enrollments of active students whose primary (or first) guardian has a phone.
     *
     * @param  list<int>|null  $sectionIds
     * @return Collection<int, Enrollment>
     */
    private function reachableEnrollments(?int $classId, ?array $sectionIds): Collection
    {
        $year = $this->roster->currentYear();
        if (! $year) {
            return new Collection;
        }

        return Enrollment::inYear($year)
            ->when($classId !== null, fn ($query) => $query->where('school_class_id', $classId))
            ->when($sectionIds !== null, fn ($query) => $query->whereIn('section_id', $sectionIds))
            ->whereHas('student', fn ($query) => $query->active())
            ->with('student.guardians') // ordered primary guardian first
            ->get()
            ->filter(function (Enrollment $enrollment) {
                $guardian = $enrollment->student->guardians->first();

                return $guardian !== null && filled($guardian->phone);
            });
    }

    /** @return array{phone: string, name: ?string, type: string} */
    private function guardianRow(Guardian $guardian): array
    {
        return ['phone' => $guardian->phone, 'name' => $guardian->name, 'type' => 'guardian'];
    }

    /**
     * @return list<array{phone: string, name: ?string, type: string}>
     */
    public function staff(): array
    {
        return StaffMember::active()->whereNotNull('phone')->get()
            ->map(fn (StaffMember $staff) => ['phone' => $staff->phone, 'name' => $staff->name, 'type' => 'staff'])
            ->values()
            ->all();
    }

    /**
     * Numbers typed in by hand, separated by commas or new lines.
     *
     * @return list<array{phone: string, name: null, type: string}>
     */
    public function custom(string $numbers): array
    {
        return collect(preg_split('/[\r\n,]+/', $numbers))
            ->map(fn (string $number) => trim($number))
            ->filter()
            ->map(fn (string $number) => ['phone' => $number, 'name' => null, 'type' => 'custom'])
            ->values()
            ->all();
    }
}
