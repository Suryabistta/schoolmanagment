<?php

namespace App\Services\Homework;

use App\Models\Homework;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\User;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Assigning homework (web and app share these rules):
 * - teachers only for sections the Roster gives them; admins for any section
 * - the subject must belong to the section's class
 * - credited to the person assigning it (an admin without a staff record assigns as the class teacher)
 */
class HomeworkService
{
    public function __construct(private Roster $roster) {}

    public function assign(User $user, int $sectionId, int $subjectId, string $title, string $description, Carbon $assignedOn, Carbon $dueOn, ?string $attachment = null): Homework
    {
        $section = Section::findOrFail($sectionId);
        abort_unless($this->roster->canAccessSection($user, $section), 403, 'You can only assign homework to your own classes.');
        $subject = Subject::where('school_class_id', $section->school_class_id)->findOrFail($subjectId);
        $year = $this->roster->currentYear() ?? throw ValidationException::withMessages(['section_id' => 'Set up an academic year first.']);

        $staff = StaffMember::where('user_id', $user->id)->first()
            ?? ($user->isSchoolAdmin() && $section->class_teacher_id ? StaffMember::find($section->class_teacher_id) : null);
        if (! $staff) {
            throw ValidationException::withMessages(['section_id' => 'Your account is not linked to a staff record, so homework cannot be credited to you. Ask a school admin to link it under Staff.']);
        }
        if ($dueOn->lt($assignedOn)) {
            throw ValidationException::withMessages(['due_on' => 'The due date must be on or after the day it is assigned.']);
        }

        return Homework::create([
            'academic_year_id' => $year->id,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'staff_id' => $staff->id,
            'title' => trim($title),
            'description' => trim($description),
            'assigned_on' => $assignedOn,
            'due_on' => $dueOn,
            'due_on_bs' => NepaliDate::bs($dueOn, 'Y-m-d'),
            'attachment' => $attachment,
            'status' => 'assigned',
        ]);
    }
}
