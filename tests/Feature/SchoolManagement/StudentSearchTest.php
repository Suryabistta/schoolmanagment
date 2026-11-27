<?php

use App\Models\Guardian;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;

beforeEach(function () {
    $this->s = schoolStructure();
});

function pickerClassTeacherOf(Section $section): User
{
    $user = teacher();
    $section->update(['class_teacher_id' => StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active'])->id]);

    return $user;
}

it('finds active students by name or admission number, with their class and section', function () {
    $sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 4);
    makeStudent('Sitara', $this->s['g6b'], $this->s['year'], attributes: ['status' => 'left']);

    $this->actingAs(schoolAdmin())->getJson(route('admin.students.search', ['for' => 'library', 'q' => 'sita']))
        ->assertOk()
        ->assertExactJson(['results' => [['id' => $sita->id, 'name' => 'Sita Testkumar', 'admission_no' => $sita->admission_no, 'class' => 'Grade 5 – A']]]);

    $this->actingAs(schoolAdmin())->getJson(route('admin.students.search', ['for' => 'library', 'q' => $sita->admission_no]))
        ->assertJsonPath('results.0.id', $sita->id);
});

it('finds a student by guardian phone for school admins only', function () {
    $sita = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $sita->guardians()->attach(Guardian::create(['name' => 'Ram', 'phone' => '9801234567'])->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $sita->school_id]);
    $search = route('admin.students.search', ['for' => 'library', 'q' => '980-1234567']);

    $this->actingAs(schoolAdmin())->getJson($search)->assertJsonPath('results.*.id', [$sita->id]);
    $this->actingAs(pickerClassTeacherOf($this->s['g5a']))->getJson($search)->assertJsonPath('results', []);
});

it('offers a teacher only their own students on the gate pass form', function () {
    makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    makeStudent('Mina', $this->s['g5b'], $this->s['year']);

    $this->actingAs(pickerClassTeacherOf($this->s['g5a']))->getJson(route('admin.students.search', ['for' => 'outpass', 'q' => 'Testkumar']))
        ->assertJsonPath('results.*.name', ['Sita Testkumar']);
});

it('offers a teacher every student on the library form, as the old list did', function () {
    makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    makeStudent('Mina', $this->s['g5b'], $this->s['year']);

    $this->actingAs(pickerClassTeacherOf($this->s['g5a']))->getJson(route('admin.students.search', ['for' => 'library', 'q' => 'Testkumar']))
        ->assertJsonCount(2, 'results');
});

it('never returns another school\'s students', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, function () {
        $s = schoolStructure();
        makeStudent('Sita', $s['g5a'], $s['year']);
    });

    $this->actingAs(schoolAdmin())->getJson(route('admin.students.search', ['for' => 'library', 'q' => 'Sita']))->assertJsonPath('results', []);
});

it('refuses users the asking form is not for', function () {
    $this->actingAs(teacher())->getJson(route('admin.students.search', ['for' => 'hostel', 'q' => 'Sita']))->assertForbidden();
    $this->actingAs(editor())->getJson(route('admin.students.search', ['q' => 'Sita']))->assertForbidden();
});

it('is not found when the asking form\'s module is off or the form is unknown', function () {
    app(ModuleManager::class)->override(current_school(), 'hostel', false);

    $this->actingAs(schoolAdmin())->getJson(route('admin.students.search', ['for' => 'hostel', 'q' => 'Sita']))->assertNotFound();
    $this->actingAs(schoolAdmin())->getJson(route('admin.students.search', ['for' => 'payroll', 'q' => 'Sita']))->assertNotFound();
});

it('sends guests to sign in', function () {
    $this->get(route('admin.students.search', ['q' => 'Sita']))->assertRedirect('/admin/login');
});
