<?php

namespace App\Services\Exams;

use App\Models\Enrollment;

/** One student's result for a term (or the weighted annual result). */
final class StudentResult
{
    /**
     * @param  array<int, array{theory: ?float, practical: ?float, absent: bool, grade: SubjectGrade}>  $subjects  keyed by subject id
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
    ) {}

    public function percent(): float
    {
        return $this->full > 0 ? round($this->obtained / $this->full * 100, 2) : 0.0;
    }

    public function passed(): bool
    {
        return $this->gpa !== null;
    }
}
