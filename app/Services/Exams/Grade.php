<?php

namespace App\Services\Exams;

/** One letter grade on the NEB scale (immutable). */
final readonly class Grade
{
    public function __construct(
        public string $letter,
        public float $point,
        public string $remark,
        public string $remarkNp,
    ) {}

    public function isNotGraded(): bool
    {
        return $this->letter === 'NG';
    }
}
