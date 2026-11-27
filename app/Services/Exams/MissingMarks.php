<?php

namespace App\Services\Exams;

use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Support\Collection;

/**
 * What is still missing before an exam term's results can be published (docs/07-EXAMS.md):
 *  - marks: per section and subject, students who take the subject with no mark, or with theory
 *    (or practical, when the subject has one) left blank. Students marked absent are not missing.
 *  - elective choices: per section and elective group, students who have not chosen yet.
 * Only active students of the term's academic year count.
 */
class MissingMarks
{
    public function __construct(private Electives $electives) {}

    /**
     * @return array{
     *     marks: list<array{section: Section, subject: Subject, students: int, missing: int}>,
     *     electives: list<array{section: Section, group: string, students: int}>,
     *     total: int,
     * }
     */
    public function forTerm(ExamTerm $term, ?Section $only = null): array
    {
        $enrollments = Enrollment::where('academic_year_id', $term->academic_year_id)
            ->when($only, fn ($q) => $q->where('section_id', $only->id))
            ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Active->value))
            ->get(['id', 'section_id'])
            ->groupBy('section_id');
        $empty = ['marks' => [], 'electives' => [], 'total' => 0];
        if ($enrollments->isEmpty()) {
            return $empty;
        }

        $sections = Section::query()->whereIn('sections.id', $enrollments->keys())
            ->join('school_classes', 'school_classes.id', '=', 'sections.school_class_id')
            ->orderBy('school_classes.sort_order')->orderBy('school_classes.name')->orderBy('sections.name')
            ->select('sections.*')->with('schoolClass')->get();
        $subjects = Subject::whereIn('school_class_id', $sections->pluck('school_class_id')->unique())->ordered()->get()->groupBy('school_class_id');
        $ids = $enrollments->flatten()->pluck('id');
        $choices = $this->electives->choicesFor($ids);
        $marks = Mark::where('exam_term_id', $term->id)->whereIn('enrollment_id', $ids)->get()
            ->keyBy(fn (Mark $m) => $m->enrollment_id.':'.$m->subject_id);

        $missingMarks = [];
        $missingChoices = [];
        foreach ($sections as $section) {
            $inSection = $enrollments[$section->id];
            $classSubjects = $subjects[$section->school_class_id] ?? collect();

            foreach ($classSubjects as $subject) {
                $takers = $inSection->filter(fn (Enrollment $e) => ! $subject->isElective() || in_array($subject->id, $choices[$e->id] ?? [], true));
                $missing = $takers->filter(fn (Enrollment $e) => ! $marks->get($e->id.':'.$subject->id)?->isCompleteFor($subject))->count();
                if ($missing > 0) {
                    $missingMarks[] = ['section' => $section, 'subject' => $subject, 'students' => $takers->count(), 'missing' => $missing];
                }
            }

            $byGroup = $inSection->flatMap(fn (Enrollment $e) => array_keys($this->electives->missingChoices($classSubjects, $choices[$e->id] ?? [])))->countBy();
            foreach ($byGroup as $group => $count) {
                $missingChoices[] = ['section' => $section, 'group' => (string) $group, 'students' => $count];
            }
        }

        return [
            'marks' => $missingMarks,
            'electives' => $missingChoices,
            'total' => array_sum(array_column($missingMarks, 'missing')) + array_sum(array_column($missingChoices, 'students')),
        ];
    }

    /**
     * Compact counts for the audit log: "Grade 5 – A · Science" => 3, "Grade 9 – A · Optional I (choice)" => 2.
     *
     * @param  array{marks: list<array<string, mixed>>, electives: list<array<string, mixed>>, total: int}  $missing
     * @return array<string, int>
     */
    public static function summary(array $missing): array
    {
        $summary = [];
        foreach ($missing['marks'] as $row) {
            $summary[$row['section']->label().' · '.$row['subject']->name] = $row['missing'];
        }
        foreach ($missing['electives'] as $row) {
            $summary[$row['section']->label().' · '.$row['group'].' (elective choice)'] = $row['students'];
        }

        return $summary;
    }

    /**
     * Missing marks per subject id for one section (results page).
     *
     * @return Collection<int, int> subject id => missing
     */
    public function bySubject(ExamTerm $term, Section $section): Collection
    {
        return collect($this->forTerm($term, $section)['marks'])->mapWithKeys(fn (array $row) => [$row['subject']->id => $row['missing']]);
    }
}
