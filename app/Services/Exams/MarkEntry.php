<?php

namespace App\Services\Exams;

use App\Models\AcademicYear;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Saving marks (web and app share these rules): only the teacher assigned to the subject+section
 * (or an admin), never for a published term, within full marks, and only for students of that section.
 * Blank theory + practical (not absent) removes the mark.
 */
class MarkEntry
{
    public function __construct(private Roster $roster, private ExamAccess $access, private AuditLogger $audit) {}

    /** @param  array<int|string, array{theory?: mixed, practical?: mixed, absent?: mixed}>  $marks  keyed by enrollment id */
    public function save(User $user, AcademicYear $year, ExamTerm $term, Section $section, Subject $subject, array $marks): int
    {
        abort_unless($term->academic_year_id === $year->id && $subject->school_class_id === $section->school_class_id, 404);
        abort_unless($this->access->canEnter($user, $year, $subject, $section->id), 403, 'You are not assigned to this subject and section.');
        if ($term->isPublished()) {
            throw ValidationException::withMessages(['marks' => 'These results are published. Ask an admin to unpublish them before changing marks.']);
        }

        $data = Validator::make(['marks' => $marks], [
            'marks' => ['array'],
            'marks.*.theory' => ['nullable', 'numeric', 'min:0', 'max:'.$subject->theory_full_marks],
            'marks.*.practical' => [$subject->hasPractical() ? 'nullable' : 'prohibited', 'numeric', 'min:0', 'max:'.$subject->practical_full_marks],
            'marks.*.absent' => ['nullable', 'boolean'],
        ], [
            'marks.*.theory.max' => 'Theory marks cannot be more than :max.',
            'marks.*.practical.max' => 'Practical marks cannot be more than :max.',
        ])->validate();

        $enrollmentIds = $this->roster->enrollmentsIn($section, $year)->pluck('id')->flip();
        $rows = collect($data['marks'] ?? [])->filter(fn ($row, $id) => $enrollmentIds->has((int) $id));
        if ($rows->count() !== count($data['marks'] ?? [])) {
            throw ValidationException::withMessages(['marks' => 'Some students are not in this section.']);
        }

        DB::transaction(function () use ($rows, $term, $subject, $user) {
            foreach ($rows as $enrollmentId => $row) {
                $absent = (bool) ($row['absent'] ?? false);
                $theory = $absent || ! isset($row['theory']) || $row['theory'] === '' ? null : (float) $row['theory'];
                $practical = $absent || ! isset($row['practical']) || $row['practical'] === '' ? null : (float) $row['practical'];
                $match = ['exam_term_id' => $term->id, 'enrollment_id' => (int) $enrollmentId, 'subject_id' => $subject->id];
                if (! $absent && $theory === null && $practical === null) {
                    Mark::where($match)->delete();

                    continue;
                }
                Mark::updateOrCreate($match, ['theory' => $theory, 'practical' => $practical, 'absent' => $absent, 'entered_by' => $user->id]);
            }
        });
        $this->audit->log('marks.saved', $term, ['section' => $section->id, 'subject' => $subject->name, 'rows' => $rows->count()]);

        return $rows->count();
    }
}
