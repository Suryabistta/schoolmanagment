<?php

use App\Models\Guardian;
use App\Models\StaffMember;
use App\Tenancy\CurrentSchool;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('finds students, staff and guardians for a school admin', function () {
    $sita = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $sita->guardians()->attach(Guardian::create(['name' => 'Ram Sharma', 'phone' => '9801234567'])->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $sita->school_id]);
    StaffMember::create(['name' => 'Sitaram Gurung', 'phone' => '9841000000', 'status' => 'active']);
    $admin = schoolAdmin();

    $this->actingAs($admin)->get(route('admin.search', ['q' => 'Sita']))->assertOk()
        ->assertSee('Sita Testkumar')->assertSee('Sitaram Gurung');
    $this->actingAs($admin)->get(route('admin.search', ['q' => '980-1234567']))->assertOk()
        ->assertSee('Ram Sharma')->assertSee(route('admin.students.show', $sita));
});

it('shows a teacher only their own students, and no staff or guardians', function () {
    makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    makeStudent('Sitara', $this->s['g5b'], $this->s['year']);
    StaffMember::create(['name' => 'Sitaram Gurung', 'status' => 'active']);
    $user = teacher();
    $this->s['g5a']->update(['class_teacher_id' => StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active'])->id]);

    $this->actingAs($user)->get(route('admin.search', ['q' => 'Sita']))->assertOk()
        ->assertSee('Sita Testkumar')->assertDontSee('Sitara Testkumar')->assertDontSee('Sitaram Gurung');
});

it('does not show another school\'s people', function () {
    app(CurrentSchool::class)->run($this->makeSchool('other'), function () {
        $s = schoolStructure();
        makeStudent('Sita', $s['g5a'], $s['year']);
        StaffMember::create(['name' => 'Sitaram Gurung', 'status' => 'active']);
    });

    $this->actingAs(schoolAdmin())->get(route('admin.search', ['q' => 'Sita']))->assertOk()
        ->assertSee('Nothing found')->assertDontSee('Sitaram Gurung');
});

it('escapes the search text it shows back', function () {
    $this->actingAs(schoolAdmin())->get(route('admin.search', ['q' => '<script>x</script>']))->assertOk()
        ->assertDontSee('<script>x</script>', false);
});

it('refuses content editors, who have no one to search', function () {
    $this->actingAs(editor())->get(route('admin.search', ['q' => 'Sita']))->assertForbidden();
});

it('puts the search box in the top bar only for those who can search', function () {
    $this->actingAs(schoolAdmin())->get('/admin')->assertSee('id="admin-global-search"', false);
    $this->actingAs(editor())->get('/admin')->assertDontSee('id="admin-global-search"', false);
});
