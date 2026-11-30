<?php

namespace App\Services\Exams;

use App\Enums\SubjectKind;
use App\Models\AcademicYear;
use App\Models\ElectiveChoice;
use App\Models\Enrollment;
use App\Models\ExamTerm;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Which subjects each student takes (docs/07-EXAMS.md).
 *
 *  - Compulsory subjects: every student of the class.
 *  - Electives: only students with an elective_choices row for their enrollment.
 *  - A group ("Optional I", picks N): each student must choose N of its subjects. Fewer is
 *    flagged as a missing choice (the result is withheld, never silently NG); more is refused.
 *
 * A class with no electives behaves exactly as before: everyone takes every subject.
 */
class Electives
{
    public function __construct(private Roster $roster, private AuditLogger $audit) {}

    /**
     * Chosen elective subject ids per enrollment.
     *
     * @param  Collection<int, int>|list<int>  $enrollmentIds
     * @return array<int, list<int>> enrollment id => subject ids
     */
    public function choicesFor(Collection|array $enrollmentIds): array
    {
        $ids = collect($enrollmentIds)->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return ElectiveChoice::whereIn('enrollment_id', $ids)->get(['enrollment_id', 'subject_id'])
            ->groupBy('enrollment_id')
            ->map(fn (Collection $rows) => $rows->pluck('subject_id')->map(fn ($id) => (int) $id)->all())
            ->all();
    }

    /**
     * The class subjects one student takes: every compulsory subject plus the electives they chose.
     *
     * @param  Collection<int, Subject>  $classSubjects
     * @param  list<int>  $chosen
     * @return Collection<int, Subject>
     */
    public function subjectsTaken(Collection $classSubjects, array $chosen): Collection
    {
        return $classSubjects->filter(fn (Subject $s) => ! $s->isElective() || in_array($s->id, $chosen, true))->values();
    }

    /**
     * Elective groups of a class, keyed by group name, in subject order.
     *
     * @param  Collection<int, Subject>  $classSubjects
     * @return array<string, array{picks: int, required: int, subjects: Collection<int, Subject>}>
     */
    public function groups(Collection $classSubjects): array
    {
        return $classSubjects->filter(fn (Subject $s) => $s->isInGroup())
            ->groupBy('elective_group')
            ->map(function (Collection $subjects) {
                $picks = max(1, (int) $subjects->max('elective_picks'));

                // While a group is still being set up it can have fewer subjects than picks.
                return ['picks' => $picks, 'required' => min($picks, $subjects->count()), 'subjects' => $subjects->values()];
            })
            ->all();
    }

    /**
     * Groups where the student has chosen fewer subjects than required.
     *
     * @param  Collection<int, Subject>  $classSubjects
     * @param  list<int>  $chosen
     * @return array<string, int> group name => number of choices still missing
     */
    public function missingChoices(Collection $classSubjects, array $chosen): array
    {
        $missing = [];
        foreach ($this->groups($classSubjects) as $name => $group) {
            $have = $group['subjects']->filter(fn (Subject $s) => in_array($s->id, $chosen, true))->count();
            if ($have < $group['required']) {
                $missing[$name] = $group['required'] - $have;
            }
        }

        return $missing;
    }

    /**
     * The enrollments (of one section) that take a subject.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, Enrollment>
     */
    public function takers(Subject $subject, Collection $enrollments): Collection
    {
        if (! $subject->isElective()) {
            return $enrollments->values();
        }
        $ids = ElectiveChoice::where('subject_id', $subject->id)->whereIn('enrollment_id', $enrollments->pluck('id'))->pluck('enrollment_id')->flip();

        return $enrollments->filter(fn (Enrollment $e) => $ids->has($e->id))->values();
    }

    /**
     * Replace the elective choices of some students of a section (the others are left alone).
     * Refuses (nothing saved) a subject that is not an elective of the class, more choices
     * than a group allows, and removing a choice that has marks in a published exam.
     *
     * @param  array<int|string, list<int|string>>  $choices  enrollment id => chosen elective subject ids
     * @return array{added: int, removed: int}
     */
    public function save(Section $section, AcademicYear $year, array $choices, string $source = 'grid'): array
    {
        $electives = Subject::where('school_class_id', $section->school_class_id)->where('kind', SubjectKind::Elective->value)->ordered()->get()->keyBy('id');
        $enrollments = $this->roster->enrollmentsIn($section, $year)->keyBy('id');
        $choices = collect($choices)->mapWithKeys(fn ($ids, $enrollmentId) => [(int) $enrollmentId => collect((array) $ids)->map(fn ($id) => (int) $id)->unique()->values()->all()]);

        $errors = [];
        if ($choices->keys()->diff($enrollments->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['choices' => __('Some students are not in this section.')]);
        }
        if ($choices->flatten()->diff($electives->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['choices' => __('Only elective subjects of this class can be chosen.')]);
        }

        $current = $this->choicesFor($choices->keys());
        $groups = $this->groups($electives->values());
        $publishedMarks = $this->marksInPublishedTerms($year, $choices->keys());

        $added = $removed = [];
        foreach ($choices as $enrollmentId => $chosen) {
            $name = $enrollments[$enrollmentId]->student->fullName();
            foreach ($groups as $group => $info) {
                $count = $info['subjects']->filter(fn (Subject $s) => in_array($s->id, $chosen, true))->count();
                if ($count > $info['picks']) {
                    $errors[] = __(':name: choose at most :picks from :group (:count ticked).', ['name' => $name, 'picks' => $info['picks'], 'group' => $group, 'count' => $count]);
                }
            }
            $had = $current[$enrollmentId] ?? [];
            foreach (array_diff($had, $chosen) as $subjectId) {
                if (isset($publishedMarks[$enrollmentId.':'.$subjectId])) {
                    $errors[] = __(':name has published marks in :subject. Unpublish that exam before removing the subject.', ['name' => $name, 'subject' => $electives[$subjectId]->name ?? $subjectId]);
                }
                $removed[] = [$enrollmentId, $subjectId];
            }
            foreach (array_diff($chosen, $had) as $subjectId) {
                $added[] = [$enrollmentId, $subjectId];
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['choices' => array_slice($errors, 0, 50)]);
        }

        DB::transaction(function () use ($added, $removed) {
            foreach ($removed as [$enrollmentId, $subjectId]) {
                ElectiveChoice::where(['enrollment_id' => $enrollmentId, 'subject_id' => $subjectId])->delete();
            }
            foreach ($added as [$enrollmentId, $subjectId]) {
                ElectiveChoice::create(['enrollment_id' => $enrollmentId, 'subject_id' => $subjectId]);
            }
        });
        if ($added || $removed) {
            $this->audit->log('electives.saved', $section, ['year' => $year->name, 'source' => $source, 'added' => count($added), 'removed' => count($removed)]);
        }

        return ['added' => count($added), 'removed' => count($removed)];
    }

    /**
     * Copy elective choices from earlier enrollments to new ones (promotion, or "copy from last year").
     * An elective carries over when the new class has an elective that is the same subject (same class),
     * has the same code, or has the same name. Group limits of the new class are respected.
     *
     * @param  array<int, Enrollment>  $pairs  earlier enrollment id => new enrollment
     * @return int choices copied
     */
    public function carryOver(array $pairs, SchoolClass $toClass): int
    {
        if ($pairs === []) {
            return 0;
        }
        $targets = Subject::where('school_class_id', $toClass->id)->where('kind', SubjectKind::Elective->value)->ordered()->get();
        if ($targets->isEmpty()) {
            return 0;
        }
        $previous = ElectiveChoice::with('subject')->whereIn('enrollment_id', array_keys($pairs))->get()->groupBy('enrollment_id');
        $existing = $this->choicesFor(collect($pairs)->map(fn (Enrollment $e) => $e->id)->values());
        $groups = $this->groups($targets);
        $copied = 0;

        foreach ($pairs as $fromId => $to) {
            $chosen = $existing[$to->id] ?? [];
            foreach ($previous[$fromId] ?? [] as $choice) {
                $match = $this->matchingSubject($choice->subject, $targets);
                if (! $match || in_array($match->id, $chosen, true)) {
                    continue;
                }
                if ($match->isInGroup()) {
                    $inGroup = $groups[$match->elective_group]['subjects']->filter(fn (Subject $s) => in_array($s->id, $chosen, true))->count();
                    if ($inGroup >= $groups[$match->elective_group]['picks']) {
                        continue;
                    }
                }
                ElectiveChoice::create(['enrollment_id' => $to->id, 'subject_id' => $match->id]);
                $chosen[] = $match->id;
                $copied++;
            }
        }

        return $copied;
    }

    /**
     * "Copy from last year" for the students of a section who have no elective choices yet.
     *
     * @return int choices copied
     */
    public function copyFromPreviousYear(Section $section, AcademicYear $year): int
    {
        $enrollments = $this->roster->enrollmentsIn($section, $year);
        $withChoices = collect($this->choicesFor($enrollments->pluck('id')))->keys()->flip();
        $previousYear = AcademicYear::where('starts_on', '<', $year->starts_on)->orderByDesc('starts_on')->first();
        if (! $previousYear) {
            return 0;
        }
        $earlier = Enrollment::inYear($previousYear)->whereIn('student_id', $enrollments->pluck('student_id'))->get()->keyBy('student_id');

        $pairs = [];
        foreach ($enrollments as $enrollment) {
            if (! $withChoices->has($enrollment->id) && $earlier->has($enrollment->student_id)) {
                $pairs[$earlier[$enrollment->student_id]->id] = $enrollment;
            }
        }
        $copied = DB::transaction(fn () => $this->carryOver($pairs, $section->schoolClass));
        if ($copied) {
            $this->audit->log('electives.copied', $section, ['from_year' => $previousYear->name, 'year' => $year->name, 'copied' => $copied]);
        }

        return $copied;
    }

    /**
     * A subject that just became an elective stays with the students who already have marks in it,
     * so nobody's results change until an admin edits the choices.
     *
     * @return int choices created
     */
    public function keepForStudentsWithMarks(Subject $subject): int
    {
        $withMarks = Mark::where('subject_id', $subject->id)->distinct()->pluck('enrollment_id');
        $have = ElectiveChoice::where('subject_id', $subject->id)->pluck('enrollment_id')->flip();
        $created = 0;
        foreach ($withMarks as $enrollmentId) {
            if (! $have->has($enrollmentId)) {
                ElectiveChoice::create(['enrollment_id' => $enrollmentId, 'subject_id' => $subject->id]);
                $created++;
            }
        }

        return $created;
    }

    /**
     * Same subject in the target class's electives: same id, else same code, else same name.
     *
     * @param  Collection<int, Subject>  $targets
     */
    private function matchingSubject(?Subject $subject, Collection $targets): ?Subject
    {
        if (! $subject) {
            return null;
        }

        return $targets->firstWhere('id', $subject->id)
            ?? ($subject->code ? $targets->first(fn (Subject $t) => $t->code && mb_strtolower($t->code) === mb_strtolower($subject->code)) : null)
            ?? $targets->first(fn (Subject $t) => mb_strtolower(trim($t->name)) === mb_strtolower(trim($subject->name)));
    }

    /**
     * "enrollment:subject" keys that have marks in a published term of the year.
     *
     * @param  Collection<int, int>  $enrollmentIds
     * @return array<string, true>
     */
    private function marksInPublishedTerms(AcademicYear $year, Collection $enrollmentIds): array
    {
        $terms = ExamTerm::where('academic_year_id', $year->id)->published()->pluck('id');
        if ($terms->isEmpty() || $enrollmentIds->isEmpty()) {
            return [];
        }

        return Mark::whereIn('exam_term_id', $terms)->whereIn('enrollment_id', $enrollmentIds)->get(['enrollment_id', 'subject_id'])
            ->mapWithKeys(fn (Mark $m) => [$m->enrollment_id.':'.$m->subject_id => true])->all();
    }
}
