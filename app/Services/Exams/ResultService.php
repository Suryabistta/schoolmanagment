<?php

namespace App\Services\Exams;

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Subject;
use App\Services\SchoolManagement\Roster;
use Illuminate\Support\Collection;

/**
 * Builds section results from marks: per-subject NEB grades, credit-weighted GPA and rank.
 *
 *  - forTerm(): one exam term.
 *  - annual(): every term of the year with weightage > 0, combined per component as
 *    Σ(weightage × percentage) / Σ(weightage). Missing marks count as 0.
 *
 * Each student is graded only on the subjects they take: compulsory ones plus their chosen
 * electives (Electives). A student still missing a required elective choice has the result
 * withheld (no GPA, no rank) and listed in StudentResult::$missingElectives.
 *
 * Rank is within the section: by GPA, then percentage; equal results share a rank (1, 1, 3).
 * Students with any NG subject have no GPA and no rank.
 */
class ResultService
{
    public function __construct(private Roster $roster, private GradeCalculator $grades, private Electives $electives) {}

    /** @return Collection<int, Subject> */
    public function subjectsFor(Section $section): Collection
    {
        return Subject::where('school_class_id', $section->school_class_id)->ordered()->get();
    }

    /** @return array{subjects: Collection<int, Subject>, results: Collection<int, StudentResult>} */
    public function forTerm(ExamTerm $term, Section $section): array
    {
        $year = AcademicYear::findOrFail($term->academic_year_id);

        return $this->build($section, $year, collect([$term]));
    }

    /** @return array{subjects: Collection<int, Subject>, results: Collection<int, StudentResult>, terms: Collection<int, ExamTerm>} */
    public function annual(AcademicYear $year, Section $section): array
    {
        $terms = ExamTerm::where('academic_year_id', $year->id)->where('weightage', '>', 0)->ordered()->get();

        return [...$this->build($section, $year, $terms), 'terms' => $terms];
    }

    /** One student's result within their section (rank included). */
    public function forEnrollment(Enrollment $enrollment, ?ExamTerm $term): ?StudentResult
    {
        $section = Section::findOrFail($enrollment->section_id);
        $data = $term ? $this->forTerm($term, $section) : $this->annual(AcademicYear::findOrFail($enrollment->academic_year_id), $section);

        return $data['results']->first(fn (StudentResult $r) => $r->enrollment->id === $enrollment->id);
    }

    /**
     * @param  Collection<int, ExamTerm>  $terms
     * @return array{subjects: Collection<int, Subject>, results: Collection<int, StudentResult>}
     */
    private function build(Section $section, AcademicYear $year, Collection $terms): array
    {
        $subjects = $this->subjectsFor($section);
        $enrollments = $this->roster->enrollmentsIn($section, $year);
        $totalWeight = $terms->count() === 1 ? 1 : max(1, $terms->sum('weightage'));
        $choices = $subjects->contains(fn (Subject $s) => $s->isElective()) ? $this->electives->choicesFor($enrollments->pluck('id')) : [];

        $marks = $terms->isEmpty() || $enrollments->isEmpty() ? collect() : Mark::whereIn('exam_term_id', $terms->pluck('id'))
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->groupBy(fn (Mark $m) => $m->enrollment_id.':'.$m->subject_id);

        $results = $enrollments->map(function (Enrollment $enrollment) use ($subjects, $terms, $marks, $totalWeight, $choices) {
            $chosen = $choices[$enrollment->id] ?? [];
            $taken = $this->electives->subjectsTaken($subjects, $chosen);
            $missingElectives = $this->electives->missingChoices($subjects, $chosen);
            $rows = [];
            $obtained = 0.0;
            $full = 0.0;
            $complete = $terms->isNotEmpty();

            foreach ($taken as $subject) {
                $byTerm = ($marks[$enrollment->id.':'.$subject->id] ?? collect())->keyBy('exam_term_id');
                $theoryPct = 0.0;
                $practicalPct = 0.0;
                $absent = false;
                foreach ($terms as $term) {
                    $weight = $terms->count() === 1 ? 1 : $term->weightage;
                    $mark = $byTerm[$term->id] ?? null;
                    if (! $mark?->isCompleteFor($subject)) {
                        $complete = false;
                    }
                    $absent = $absent || (bool) $mark?->absent;
                    $theoryPct += $weight * GradeCalculator::percent($mark?->absent ? 0 : $mark?->theory, $subject->theory_full_marks);
                    if ($subject->hasPractical()) {
                        $practicalPct += $weight * GradeCalculator::percent($mark?->absent ? 0 : $mark?->practical, $subject->practical_full_marks);
                    }
                }
                $theoryPct /= $totalWeight;
                $practicalPct /= $totalWeight;

                $theory = round($theoryPct * $subject->theory_full_marks / 100, 2);
                $practical = $subject->hasPractical() ? round($practicalPct * $subject->practical_full_marks / 100, 2) : null;
                $grade = $this->grades->subject(
                    $theory, $subject->theory_full_marks, $subject->theory_pass_marks,
                    $practical, $subject->practical_full_marks, $subject->practical_pass_marks,
                );

                $rows[$subject->id] = ['theory' => $theory, 'practical' => $practical, 'absent' => $absent && $terms->count() === 1, 'grade' => $grade];
                $obtained += $theory + (float) $practical;
                $full += $subject->fullMarks();
            }

            $gpa = $taken->isEmpty() || $missingElectives !== [] ? null : $this->grades->gpa($taken->map(fn (Subject $s) => [$rows[$s->id]['grade'], $s->credit_hours]));

            return new StudentResult(
                $enrollment, $rows, round($obtained, 2), $full, $gpa, $this->grades->forGpa($gpa),
                $complete && $taken->isNotEmpty() && $missingElectives === [], missingElectives: $missingElectives,
            );
        });

        $this->rank($results);

        return ['subjects' => $subjects, 'results' => $results->values()];
    }

    /** @param  Collection<int, StudentResult>  $results */
    private function rank(Collection $results): void
    {
        $ranked = $results->filter(fn (StudentResult $r) => $r->gpa !== null)
            ->sort(fn (StudentResult $a, StudentResult $b) => [$b->gpa, $b->percent()] <=> [$a->gpa, $a->percent()])
            ->values();

        $previous = null;
        foreach ($ranked as $i => $result) {
            $key = [$result->gpa, $result->percent()];
            $result->rank = $previous !== null && $previous[0] === $key ? $previous[1] : $i + 1;
            $previous = [$key, $result->rank];
        }
    }
}
