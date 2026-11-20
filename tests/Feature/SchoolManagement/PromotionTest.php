<?php

use App\Models\Enrollment;
use App\Models\Student;
use App\Tenancy\CurrentSchool;

beforeEach(function () {
    $this->actingAs(schoolAdmin());
    $this->s = schoolStructure();
});

it('previews a class and suggests the next year and class', function () {
    makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1);
    makeStudent('Leftie', $this->s['g5a'], $this->s['year'], 2, ['status' => 'left']);

    $this->get("/admin/students/promote?from_year_id={$this->s['year']->id}&from_class_id={$this->s['g5']->id}")
        ->assertOk()->assertSee('Asha')->assertDontSee('Leftie')
        ->assertSee('<option value="'.$this->s['next']->id.'" selected', false)
        ->assertSee('<option value="'.$this->s['g6']->id.'" selected', false);
});

it('promotes a class into the next year, keeping section names and numbering rolls alphabetically', function () {
    makeStudent('Chandra', $this->s['g5a'], $this->s['year'], 1);
    makeStudent('Asha', $this->s['g5a'], $this->s['year'], 2);
    makeStudent('Bimal', $this->s['g5b'], $this->s['year'], 1);
    makeStudent('Leftie', $this->s['g5a'], $this->s['year'], 3, ['status' => 'left']);

    $this->post('/admin/students/promote', [
        'from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id,
        'to_year_id' => $this->s['next']->id, 'to_class_id' => $this->s['g6']->id,
    ])->assertRedirect()->assertSessionHas('success', 'Promoted 3 students to Grade 6 for 2084.');

    $next = Enrollment::inYear($this->s['next'])->with('student')->get()->keyBy('student.first_name');
    expect($next)->toHaveCount(3)
        ->and($next['Asha']->section_id)->toBe($this->s['g6a']->id)->and($next['Asha']->roll_no)->toBe(1)
        ->and($next['Chandra']->section_id)->toBe($this->s['g6a']->id)->and($next['Chandra']->roll_no)->toBe(2)
        ->and($next['Bimal']->section_id)->toBe($this->s['g6b']->id)->and($next['Bimal']->roll_no)->toBe(1);
    expect(Enrollment::inYear($this->s['year'])->count())->toBe(4); // history kept

    // Running it again skips everyone already placed.
    $this->post('/admin/students/promote', [
        'from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id,
        'to_year_id' => $this->s['next']->id, 'to_class_id' => $this->s['g6']->id,
    ])->assertSessionHas('success', fn ($m) => str_contains($m, '3 already had a place'));
});

it('promotes only the ticked students into one section, keeping roll numbers', function () {
    $asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 5);
    makeStudent('Bimal', $this->s['g5a'], $this->s['year'], 6);

    $this->post('/admin/students/promote', [
        'from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id, 'from_section_id' => $this->s['g5a']->id,
        'to_year_id' => $this->s['next']->id, 'to_class_id' => $this->s['g6']->id, 'to_section_id' => $this->s['g6b']->id,
        'select_students' => 1, 'student_ids' => [$asha->id], 'keep_roll_numbers' => 1,
    ])->assertSessionHasNoErrors();

    $placed = Enrollment::inYear($this->s['next'])->get();
    expect($placed)->toHaveCount(1)
        ->and($placed->first()->student_id)->toBe($asha->id)
        ->and($placed->first()->section_id)->toBe($this->s['g6b']->id)
        ->and($placed->first()->roll_no)->toBe(5);
});

it('graduates a final class', function () {
    makeStudent('Asha', $this->s['g6a'], $this->s['year']);
    makeStudent('Bimal', $this->s['g5a'], $this->s['year']);

    $this->post('/admin/students/promote', ['from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g6']->id, 'to_class_id' => ''])
        ->assertSessionHas('success', 'Marked 1 students as graduated.');

    expect(Student::firstWhere('first_name', 'Asha')->status->value)->toBe('graduated')
        ->and(Student::firstWhere('first_name', 'Bimal')->status->value)->toBe('active')
        ->and(Enrollment::inYear($this->s['next'])->count())->toBe(0);
});

it('validates promotions', function () {
    $other = $this->makeSchool('other');
    $foreignYear = app(CurrentSchool::class)->run($other, fn () => schoolStructure()['next']);

    $this->post('/admin/students/promote', ['from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id, 'to_class_id' => $this->s['g6']->id])
        ->assertSessionHasErrors('to_year_id');
    $this->post('/admin/students/promote', ['from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id, 'to_class_id' => $this->s['g6']->id, 'to_year_id' => $foreignYear->id])
        ->assertSessionHasErrors('to_year_id');
    $this->post('/admin/students/promote', ['from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id, 'to_class_id' => $this->s['g6']->id, 'to_year_id' => $this->s['year']->id])
        ->assertSessionHasErrors('to_year_id');
    $this->post('/admin/students/promote', ['from_year_id' => $this->s['year']->id, 'from_class_id' => $this->s['g5']->id, 'to_class_id' => $this->s['g6']->id, 'to_year_id' => $this->s['next']->id, 'to_section_id' => $this->s['g5a']->id])
        ->assertSessionHasErrors('to_section_id');
});
