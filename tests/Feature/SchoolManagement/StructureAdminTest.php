<?php

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\User;

beforeEach(fn () => $this->actingAs(schoolAdmin()));

it('creates academic years from BS dates and keeps a single current year', function () {
    $this->get('/admin/academic-years/create')->assertOk()
        ->assertSee('<script type="application/json" id="bs-calendar">', false)
        ->assertSee('name="starts_on"', false);

    $this->post('/admin/academic-years', ['name' => '2083', 'starts_on_bs' => '2083-01-01', 'ends_on_bs' => '2083-12-30', 'is_current' => 1])
        ->assertRedirect('/admin/academic-years')->assertSessionHasNoErrors();
    $first = AcademicYear::firstWhere('name', '2083');
    expect($first->starts_on->toDateString())->toBe('2026-04-14')
        ->and($first->is_current)->toBeTrue();

    $this->post('/admin/academic-years', ['name' => '2084', 'starts_on' => '2027-04-14', 'ends_on' => '2028-04-12', 'is_current' => 1])->assertSessionHasNoErrors();
    expect($first->fresh()->is_current)->toBeFalse()
        ->and(AcademicYear::current()->pluck('name')->all())->toBe(['2084']);

    $this->post("/admin/academic-years/{$first->id}/current")->assertRedirect();
    expect(AcademicYear::current()->pluck('name')->all())->toBe(['2083']);

    $this->get('/admin/academic-years')->assertOk()->assertSee('2083')->assertSee('2084')->assertSee('Current');
});

it('validates academic years, including bad BS dates and duplicates', function () {
    AcademicYear::create(['name' => '2083', 'starts_on' => '2026-04-14', 'ends_on' => '2027-04-13']);

    $this->post('/admin/academic-years', ['name' => '2083', 'starts_on_bs' => '2083-13-45', 'ends_on' => '2020-01-01'])
        ->assertSessionHasErrors(['name', 'starts_on']);
    $this->post('/admin/academic-years', ['name' => 'next year', 'starts_on' => '2027-04-14', 'ends_on' => '2027-01-01'])
        ->assertSessionHasErrors(['name', 'ends_on']);
});

it('edits and deletes an academic year, but not one with enrollments', function () {
    $s = schoolStructure();
    makeStudent('Asha', $s['g5a'], $s['year']);

    $this->get("/admin/academic-years/{$s['next']->id}/edit")->assertOk()->assertSee('2084');
    $this->put("/admin/academic-years/{$s['next']->id}", ['name' => '2084/85', 'starts_on' => '2027-04-14', 'ends_on' => '2028-04-12'])->assertSessionHasNoErrors();
    expect($s['next']->fresh()->name)->toBe('2084/85');

    $this->delete("/admin/academic-years/{$s['year']->id}")->assertSessionHas('error');
    expect(AcademicYear::find($s['year']->id))->not->toBeNull();

    $this->delete("/admin/academic-years/{$s['next']->id}")->assertRedirect('/admin/academic-years');
    expect(AcademicYear::find($s['next']->id))->toBeNull();
});

it('creates classes with a default section and rejects duplicates', function () {
    $this->post('/admin/classes', ['name' => 'Grade 11', 'stream' => 'science', 'sort_order' => 14])->assertSessionHasNoErrors();
    $class = SchoolClass::firstWhere('name', 'Grade 11');
    expect($class->label())->toBe('Grade 11 (Science)')
        ->and($class->sections()->pluck('name')->all())->toBe(['A']);

    $this->post('/admin/classes', ['name' => 'Grade 11', 'stream' => 'science'])->assertSessionHasErrors('name');
    $this->post('/admin/classes', ['name' => 'Grade 11', 'stream' => 'management'])->assertSessionHasNoErrors();
    $this->post('/admin/classes', ['name' => 'Grade 11', 'stream' => 'astrology'])->assertSessionHasErrors('stream');

    $this->get('/admin/classes')->assertOk()->assertSee('Grade 11 (Science)')->assertSee('Grade 11 (Management)');
    $this->get("/admin/classes/{$class->id}/edit")->assertOk();
    $this->put("/admin/classes/{$class->id}", ['name' => 'Class 11', 'stream' => 'science', 'sort_order' => 1])->assertSessionHasNoErrors();
    expect($class->fresh()->name)->toBe('Class 11');
});

it('adds the standard NEB classes once, with chosen +2 streams', function () {
    $this->post('/admin/classes/defaults', ['streams' => ['science', 'management']])->assertRedirect();
    expect(SchoolClass::count())->toBe(13 + 4)
        ->and(Section::count())->toBe(17)
        ->and(SchoolClass::ordered()->first()->name)->toBe('Nursery');

    $this->post('/admin/classes/defaults', ['streams' => ['science']])->assertSessionHas('success', 'All standard classes already exist.');
    expect(SchoolClass::count())->toBe(17);
});

it('manages sections with a class teacher and protects enrolled ones', function () {
    $s = schoolStructure();
    $staff = StaffMember::create(['name' => 'Test Teacher', 'status' => 'active']);

    $this->get("/admin/classes/{$s['g5']->id}/sections/create")->assertOk()->assertSee('value="C"', false)->assertSee('Test Teacher');
    $this->post("/admin/classes/{$s['g5']->id}/sections", ['name' => 'C', 'class_teacher_id' => $staff->id, 'capacity' => 40])->assertSessionHasNoErrors();
    $c = Section::firstWhere(['school_class_id' => $s['g5']->id, 'name' => 'C']);
    expect($c->class_teacher_id)->toBe($staff->id);

    $this->post("/admin/classes/{$s['g5']->id}/sections", ['name' => 'C'])->assertSessionHasErrors('name');
    $this->post("/admin/classes/{$s['g6']->id}/sections", ['name' => 'C'])->assertSessionHasNoErrors(); // other class: fine

    $this->get("/admin/sections/{$c->id}/edit")->assertOk();
    $this->put("/admin/sections/{$c->id}", ['name' => 'D', 'capacity' => 35, 'class_teacher_id' => ''])->assertSessionHasNoErrors();
    expect($c->fresh()->name)->toBe('D')->and($c->fresh()->class_teacher_id)->toBeNull();

    makeStudent('Asha', $s['g5a'], $s['year']);
    $this->delete("/admin/sections/{$s['g5a']->id}")->assertSessionHas('error');
    $this->delete("/admin/classes/{$s['g5']->id}")->assertSessionHas('error');
    $this->delete("/admin/sections/{$c->id}")->assertRedirect('/admin/classes');
    $this->delete("/admin/classes/{$s['g6']->id}")->assertRedirect('/admin/classes');
    expect(SchoolClass::find($s['g6']->id))->toBeNull();
});

it('limits school structure to school admins', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));
    $s = schoolStructure();

    $this->get('/admin/academic-years')->assertForbidden();
    $this->get('/admin/classes')->assertForbidden();
    $this->post('/admin/classes', ['name' => 'Grade 9'])->assertForbidden();
    $this->get("/admin/sections/{$s['g5a']->id}/edit")->assertForbidden();
})->with(['editor', 'teacher', 'accountant']);
