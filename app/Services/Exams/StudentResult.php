<?php

namespace App\Services\Exams;

use App\Models\Enrollment;

/**
 * One student's result for a term (or the weighted annual result).
 * $subjects holds only the subjects the student takes (compulsory + chosen electives).
 * $missingElectives lists elective groups still lacking a choice; such a result is withheld
 * (no GPA, no rank) instead of being graded NG for a subject the student may not take.
 */
final class StudentResult
{
    /**
     * @param  array<int, array{theory: ?float, practical: ?float, absent: bool, grade: SubjectGrade}>  $subjects  keyed by subject id
     * @param  array<string, int>  $missingElectives  elective group => choices still missing
     */
    public function __construct(
        public readonly Enrollment $enrollment,
        public readonly array $subjects,
        public readonly float $obtained,
        public readonly float $full,
        public readonly ?float $gpa,
        public readonly Grade $grade,
        public readonly bool $complete,
        public ?int $rank = null,
        public readonly array $missingElectives = [],
    ) {}

    /** Whether the student takes this subject (always true for compulsory subjects). */
    public function takes(int $subjectId): bool
    {
        return isset($this->subjects[$subjectId]);
    }

    /** No GPA or rank until every required elective choice is recorded. */
    public function isWithheld(): bool
    {
        return $this->missingElectives !== [];
    }

    public function percent(): float
    {
        return $this->full > 0 ? round($this->obtained / $this->full * 100, 2) : 0.0;
    }

    public function passed(): bool
    {
        return $this->gpa !== null;
    }
}
