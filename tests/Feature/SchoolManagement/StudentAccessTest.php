<?php

use App\Models\StaffMember;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Services\SchoolManagement\Roster;
use App\Tenancy\CurrentSchool;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1, ['address' => 'Secret Ward 9']);
    $this->bimal = makeStudent('Bimal', $this->s['g6a'], $this->s['year'], 1);
});

afterEach(fn () => Roster::flushResolvers());

it('shows a teacher only the students of sections they are class teacher of, without sensitive details', function () {
    $user = teacher();
    $staff = StaffMember::create(['name' => $user->name, 'user_id' => $user->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    $this->actingAs($user);

    $this->get('/admin/students')->assertOk()->assertSee('Asha')->assertDontSee('Bimal')
        ->assertDontSee('Admit a student')->assertDontSee('Export CSV');
    $this->get("/admin/students/{$this->asha->id}")->assertOk()->assertSee('Asha')->assertDontSee('Secret Ward 9');
    $this->get("/admin/students/{$this->bimal->id}")->assertForbidden();

    // Teachers cannot change anything.
    $this->get('/admin/students/create')->assertForbidden();
    $this->post('/admin/students', ['first_name' => 'X'])->assertForbidden();
    $this->get("/admin/students/{$this->asha->id}/edit")->assertForbidden();
    $this->delete("/admin/students/{$this->asha->id}")->assertForbidden();
    $this->get('/admin/students/export')->assertForbidden();
    $this->get('/admin/students/import')->assertForbidden();
    $this->get('/admin/students/promote')->assertForbidden();
});

it('drops a teacher\'s access when their staff record is marked as left', function () {
    $user = teacher();
    $staff = StaffMember::create(['name' => $user->name, 'user_id' => $user->id, 'status' => 'left']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);

    $this->actingAs($user)->get("/admin/students/{$this->asha->id}")->assertForbidden();
    $this->get('/admin/students')->assertOk()->assertDontSee('Asha');
});

it('lets other modules widen a teacher\'s sections through the Roster', function () {
    $user = teacher();
    Roster::resolveSectionsUsing(fn ($u) => $u->is($user) ? [$this->s['g6a']->id] : []);

    $this->actingAs($user)->get('/admin/students')->assertSee('Bimal')->assertDontSee('Asha');
});

it('gives accountants a read-only list of all students without details', function () {
    $this->actingAs(accountant());

    $this->get('/admin/students')->assertOk()->assertSee('Asha')->assertSee('Bimal');
    $this->get("/admin/students/{$this->asha->id}")->assertOk()->assertDontSee('Secret Ward 9');
    $this->get("/admin/students/{$this->asha->id}/edit")->assertForbidden();
    $this->get('/admin/students/export')->assertForbidden();
});

it('keeps content editors out', function () {
    $this->actingAs(editor())->get('/admin/students')->assertForbidden();
    $this->get("/admin/students/{$this->asha->id}")->assertForbidden();
});

it('never shows or touches another school\'s students', function () {
    $other = $this->makeSchool('other');
    $foreign = app(CurrentSchool::class)->run($other, function () {
        $s = schoolStructure();

        return makeStudent('Foreignstudent', $s['g5a'], $s['year'], 1);
    });
    expect($foreign->admission_no)->toBe('2083-0001'); // numbering is per school

    $this->actingAs(schoolAdmin());
    $this->get('/admin/students')->assertOk()->assertDontSee('Foreignstudent');
    $this->get('/admin/students?q=Foreign')->assertDontSee('Foreignstudent');
    $this->get("/admin/students/{$foreign->id}")->assertNotFound();
    $this->get("/admin/students/{$foreign->id}/edit")->assertNotFound();
    $this->put("/admin/students/{$foreign->id}", ['first_name' => 'Hacked'])->assertNotFound();
    $this->delete("/admin/students/{$foreign->id}")->assertNotFound();
    $this->get('/admin/students/export')->assertOk()->assertDontSee('Foreignstudent');

    expect(Student::count())->toBe(2)
        ->and(app(CurrentSchool::class)->run($other, fn () => Student::first()->first_name))->toBe('Foreignstudent');
});

it('hides everything when the students module is off', function () {
    app(ModuleManager::class)->override($this->school, 'students', false);
    $this->actingAs(schoolAdmin());

    foreach (['/admin/students', "/admin/students/{$this->asha->id}", '/admin/classes', '/admin/academic-years', '/admin/students/import', '/admin/students/promote'] as $url) {
        $this->get($url)->assertNotFound();
    }
    $this->get('/admin')->assertOk()->assertDontSee('/admin/students"', false)->assertDontSee('Classes &amp; sections', false);

    app(ModuleManager::class)->override($this->school, 'students', true);
    $this->get('/admin')->assertSee('Classes &amp; sections', false);
    $this->get('/admin/students')->assertOk()->assertSee('Asha'); // data kept
});
