<?php

namespace App\Services\Exams;

/**
 * A graded subject: theory and practical graded separately (NEB), plus the final grade.
 * Percentages are 0–100; practical values are null when the subject has no practical.
 */
final readonly class SubjectGrade
{
    public function __construct(
        public float $theoryPercent,
        public Grade $theoryGrade,
        public ?float $practicalPercent,
        public ?Grade $practicalGrade,
        public float $percent,
        public Grade $finalGrade,
    ) {}

    public function passed(): bool
    {
        return ! $this->finalGrade->isNotGraded();
    }

    public function point(): float
    {
        return $this->finalGrade->point;
    }
}
