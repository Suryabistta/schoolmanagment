<?php

namespace App\Services\Exams;

use InvalidArgumentException;

/**
 * NEB letter grading. Pure (no database): give it percentages or marks, get grades back.
 * The scale comes from config/exams.php so it can change without code changes.
 *
 * Rules (docs/07-EXAMS.md):
 *  - Theory and practical are graded separately from their own percentage.
 *  - A component below its pass marks is NG, and then the subject's final grade is NG.
 *  - Otherwise the final grade comes from the combined percentage (theory + practical marks
 *    over theory + practical full marks).
 *  - GPA = Σ(grade point × credit hours) / Σ(credit hours), rounded to 2 decimals.
 *    If any subject is NG there is no GPA (the result is NG).
 */
final class GradeCalculator
{
    private const EPSILON = 0.000001;

    /** @var list<array{grade: string, min: float, point: float, gpa_min: float, remark: string, remark_np: string}> */
    private array $grades;

    private Grade $notGraded;

    /**
     * @param  list<array<string, mixed>>  $grades  best first
     * @param  array<string, mixed>  $notGraded
     */
    public function __construct(array $grades, array $notGraded, private int $decimals = 2)
    {
        if ($grades === []) {
            throw new InvalidArgumentException('The grading scale is empty.');
        }
        usort($grades, fn ($a, $b) => $b['min'] <=> $a['min']);
        $this->grades = array_map(fn ($g) => [
            'grade' => (string) $g['grade'], 'min' => (float) $g['min'], 'point' => (float) $g['point'],
            'gpa_min' => (float) ($g['gpa_min'] ?? $g['point']), 'remark' => (string) ($g['remark'] ?? ''), 'remark_np' => (string) ($g['remark_np'] ?? ''),
        ], $grades);
        $this->notGraded = new Grade((string) ($notGraded['grade'] ?? 'NG'), (float) ($notGraded['point'] ?? 0), (string) ($notGraded['remark'] ?? ''), (string) ($notGraded['remark_np'] ?? ''));
    }

    public static function fromConfig(): self
    {
        return new self(config('exams.grades'), config('exams.not_graded'), (int) config('exams.gpa_decimals', 2));
    }

    /** Lowest percentage that is not NG (35 on the NEB scale). */
    public function minimumPercent(): float
    {
        return end($this->grades)['min'];
    }

    public function notGraded(): Grade
    {
        return $this->notGraded;
    }

    /** Letter grade for a percentage (0–100). */
    public function forPercent(float $percent): Grade
    {
        $percent = round($percent, 4);
        foreach ($this->grades as $g) {
            if ($percent + self::EPSILON >= $g['min']) {
                return new Grade($g['grade'], $g['point'], $g['remark'], $g['remark_np']);
            }
        }

        return $this->notGraded;
    }

    /** Letter for an overall GPA; NG for null. */
    public function forGpa(?float $gpa): Grade
    {
        if ($gpa === null) {
            return $this->notGraded;
        }
        foreach ($this->grades as $g) {
            if ($gpa + self::EPSILON >= $g['gpa_min']) {
                return new Grade($g['grade'], $g['point'], $g['remark'], $g['remark_np']);
            }
        }

        return $this->notGraded;
    }

    public static function percent(?float $obtained, float $full): float
    {
        return $full > 0 ? max(0.0, min(100.0, (float) $obtained / $full * 100)) : 0.0;
    }

    /**
     * Grade a subject from marks. Null obtained marks (absent / not entered) count as 0.
     * Pass marks default to the scale's minimum percentage of the full marks.
     */
    public function subject(
        ?float $theory, float $theoryFull, ?float $theoryPass = null,
        ?float $practical = null, float $practicalFull = 0, ?float $practicalPass = null,
    ): SubjectGrade {
        $hasPractical = $practicalFull > 0;
        $theoryPassPct = $theoryPass === null ? null : self::percent($theoryPass, $theoryFull);
        $practicalPassPct = $hasPractical && $practicalPass !== null ? self::percent($practicalPass, $practicalFull) : null;
        $totalFull = $theoryFull + ($hasPractical ? $practicalFull : 0);
        $total = self::percent((float) $theory + ($hasPractical ? (float) $practical : 0), $totalFull);

        return $this->subjectFromPercents(
            self::percent($theory, $theoryFull), $theoryPassPct,
            $hasPractical ? self::percent($practical, $practicalFull) : null, $practicalPassPct,
            $total,
        );
    }

    /**
     * Grade a subject from percentages (used for weighted annual results).
     * $total is the combined percentage; pass percentages default to minimumPercent().
     */
    public function subjectFromPercents(float $theory, ?float $theoryPass, ?float $practical, ?float $practicalPass, float $total): SubjectGrade
    {
        $theoryGrade = $this->component($theory, $theoryPass);
        $practicalGrade = $practical === null ? null : $this->component($practical, $practicalPass);

        $failed = $theoryGrade->isNotGraded() || ($practicalGrade?->isNotGraded() ?? false);
        $final = $failed ? $this->notGraded : $this->forPercent($total);

        return new SubjectGrade(round($theory, 2), $theoryGrade, $practical === null ? null : round($practical, 2), $practicalGrade, round($total, 2), $final);
    }

    /** A component is NG below its pass percentage or below the scale's minimum, whichever is higher. */
    private function component(float $percent, ?float $passPercent): Grade
    {
        $pass = max($passPercent ?? 0, $this->minimumPercent());

        return round($percent, 4) + self::EPSILON >= $pass ? $this->forPercent($percent) : $this->notGraded;
    }

    /**
     * Credit-hour weighted GPA. Null when any subject is NG or there are no credit hours.
     *
     * @param  iterable<array{0: SubjectGrade|float, 1: float}>  $subjects  [grade or grade point, credit hours]
     */
    public function gpa(iterable $subjects): ?float
    {
        $points = 0.0;
        $credits = 0.0;
        foreach ($subjects as [$grade, $credit]) {
            if ($grade instanceof SubjectGrade) {
                if (! $grade->passed()) {
                    return null;
                }
                $grade = $grade->point();
            }
            $points += $grade * $credit;
            $credits += $credit;
        }

        return $credits > 0 ? round($points / $credits, $this->decimals) : null;
    }
}
