<?php

use App\Services\Exams\GradeCalculator;

beforeEach(fn () => $this->calc = GradeCalculator::fromConfig());

it('maps percentages to NEB letter grades and points at every boundary', function (float $pct, string $letter, float $point) {
    $g = $this->calc->forPercent($pct);
    expect($g->letter)->toBe($letter)->and($g->point)->toBe($point);
})->with([
    [100, 'A+', 4.0], [90, 'A+', 4.0], [89.99, 'A', 3.6], [80, 'A', 3.6], [79.99, 'B+', 3.2], [70, 'B+', 3.2],
    [69.5, 'B', 2.8], [60, 'B', 2.8], [59.99, 'C+', 2.4], [50, 'C+', 2.4], [49, 'C', 2.0], [40, 'C', 2.0],
    [39.99, 'D', 1.6], [35, 'D', 1.6], [34.99, 'NG', 0.0], [0, 'NG', 0.0],
]);

it('reads the scale from config so it can be changed', function () {
    config(['exams.grades' => [['grade' => 'P', 'min' => 50, 'point' => 1.0]]]);
    $calc = GradeCalculator::fromConfig();

    expect($calc->forPercent(55)->letter)->toBe('P')->and($calc->forPercent(49)->letter)->toBe('NG')->and($calc->minimumPercent())->toBe(50.0);
});

it('grades theory and practical separately and combines them for the final grade', function () {
    // Science: TH 75 (pass 26.25), PR 25 (pass 8.75). 60/75 = 80% A, 24/25 = 96% A+, total 84/100 = A.
    $g = $this->calc->subject(60, 75, 26.25, 24, 25, 8.75);

    expect($g->theoryGrade->letter)->toBe('A')->and($g->practicalGrade->letter)->toBe('A+')
        ->and($g->percent)->toBe(84.0)->and($g->finalGrade->letter)->toBe('A')->and($g->point())->toBe(3.6)->and($g->passed())->toBeTrue();
});

it('gives NG for the subject when either component is below its pass marks', function () {
    $theoryFail = $this->calc->subject(20, 75, 26.25, 25, 25, 8.75); // 45% total but theory 26.7%
    $practicalFail = $this->calc->subject(75, 75, 26.25, 5, 25, 8.75);

    expect($theoryFail->theoryGrade->letter)->toBe('NG')->and($theoryFail->finalGrade->letter)->toBe('NG')->and($theoryFail->passed())->toBeFalse()
        ->and($practicalFail->practicalGrade->letter)->toBe('NG')->and($practicalFail->theoryGrade->letter)->toBe('A+')->and($practicalFail->finalGrade->letter)->toBe('NG');
});

it('passes exactly at the pass marks and respects pass marks set above 35%', function () {
    expect($this->calc->subject(35, 100, 35)->finalGrade->letter)->toBe('D')
        ->and($this->calc->subject(38, 100, 40)->finalGrade->letter)->toBe('NG')
        ->and($this->calc->subject(40, 100, 40)->finalGrade->letter)->toBe('C');
});

it('never grades below the NEB minimum even if pass marks are set lower', function () {
    expect($this->calc->subject(30, 100, 20)->finalGrade->letter)->toBe('NG');
});

it('treats absent or missing marks as zero', function () {
    $g = $this->calc->subject(null, 100, 35);
    expect($g->finalGrade->letter)->toBe('NG')->and($g->percent)->toBe(0.0);
});

it('has no practical grade for theory-only subjects', function () {
    $g = $this->calc->subject(91, 100, 35);
    expect($g->practicalGrade)->toBeNull()->and($g->practicalPercent)->toBeNull()->and($g->finalGrade->letter)->toBe('A+');
});

it('calculates a credit-hour weighted GPA rounded to two decimals', function () {
    $gpa = $this->calc->gpa([
        [$this->calc->subject(95, 100, 35), 5],   // A+ 4.0
        [$this->calc->subject(65, 100, 35), 4],   // B 2.8
        [$this->calc->subject(45, 100, 35), 3],   // C 2.0
    ]);
    // (20 + 11.2 + 6) / 12 = 3.1
    expect($gpa)->toBe(3.1)
        ->and($this->calc->gpa([[4.0, 1], [3.6, 2]]))->toBe(3.73)
        ->and($this->calc->gpa([]))->toBeNull();
});

it('gives no GPA when any subject is NG', function () {
    expect($this->calc->gpa([[$this->calc->subject(95, 100, 35), 4], [$this->calc->subject(10, 100, 35), 4]]))->toBeNull();
});

it('maps a GPA to an overall letter grade', function (?float $gpa, string $letter) {
    expect($this->calc->forGpa($gpa)->letter)->toBe($letter);
})->with([[4.0, 'A+'], [3.6, 'A+'], [3.59, 'A'], [3.2, 'A'], [2.8, 'B+'], [2.4, 'B'], [2.0, 'C+'], [1.6, 'C'], [1.59, 'D'], [null, 'NG']]);

it('grades from weighted percentages', function () {
    $g = $this->calc->subjectFromPercents(70, 35, 90, 35, 75);
    expect($g->theoryGrade->letter)->toBe('B+')->and($g->practicalGrade->letter)->toBe('A+')->and($g->finalGrade->letter)->toBe('B+');
});

it('clamps percentages to 0–100', function () {
    expect(GradeCalculator::percent(120, 100))->toBe(100.0)->and(GradeCalculator::percent(5, 0))->toBe(0.0);
});

it('rejects an empty scale', function () {
    new GradeCalculator([], []);
})->throws(InvalidArgumentException::class);
