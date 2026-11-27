<?php

use App\Models\StaffMember;

it('lists daily work before the website, with the website group folding away', function () {
    $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
        ->assertSeeInOrder(['>Students<', '>Attendance<', '>Exams &amp; results<', '>Fees<', '>Library<', 'aria-controls="nav-website"', '>News<', '>Users<'], false)
        ->assertSee('x-data="navGroup(', false);
});

it('opens the website group on its own pages', function () {
    $this->actingAs(schoolAdmin())->get(route('admin.news.index'))->assertOk()
        ->assertSee("navGroup('admin-nav:nav-website', true, true)", false);
});

it('shows a teacher only the areas a teacher works in', function () {
    $this->actingAs(teacher())->get('/admin')->assertOk()
        ->assertSee('>Students<', false)->assertSee('>Attendance<', false)
        ->assertDontSee('>News<', false)->assertDontSee('>Fees<', false)->assertDontSee('>Users<', false)->assertDontSee('aria-controls="nav-website"', false);
});

it('offers a skip link to the page content', function () {
    $this->actingAs(editor())->get('/admin')->assertOk()
        ->assertSee('href="#main"', false)->assertSee('<main id="main"', false);
});

it('gives a class teacher the Send SMS link, but not the SMS log and settings', function () {
    $s = schoolStructure();
    $user = teacher();
    $s['g5a']->update(['class_teacher_id' => StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active'])->id]);

    $this->actingAs($user)->get('/admin')->assertOk()
        ->assertSee(route('admin.messaging.compose'))->assertSee('data-action="sms"', false)
        ->assertDontSee(route('admin.messaging.index').'"', false);
    $this->actingAs(teacher())->get('/admin')->assertDontSee(route('admin.messaging.compose'));
});

it('folds every sidebar group except the one holding the current page', function () {
    $this->actingAs(schoolAdmin())->get(route('admin.students.index'))->assertOk()
        ->assertSee("navGroup('admin-nav:nav-people', true, true)", false)
        ->assertSee("navGroup('admin-nav:nav-finance', false, false)", false);
});

it('shows a group with one link for this user as that link alone', function () {
    // A teacher's only Finance link is "My payslips" (they have a staff record).
    $user = teacher();
    StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active']);

    $this->actingAs($user)->get('/admin')->assertOk()
        ->assertSee('>My payslips<', false)
        ->assertDontSee('aria-controls="nav-finance"', false);
});

it('puts a module\'s screens in tabs under the page header, with the current one marked', function () {
    $this->actingAs(schoolAdmin())->get(route('admin.fees.receipts.index'))->assertOk()
        ->assertSee('aria-label="Sections of this page"', false)
        ->assertSee('data-tab aria-current="page">Receipts</a>', false)
        ->assertSeeInOrder(['>Counter<', '>Receipts<', '>Outstanding dues<', '>Settings &amp; gateways<'], false);
});

it('leaves out tabs the user may not open, and the whole bar when one tab is left', function () {
    $this->actingAs(accountant())->get(route('admin.fees.index'))->assertOk()
        ->assertSee('>Outstanding dues<', false)->assertDontSee('Settings &amp; gateways', false);

    $user = teacher();
    $section = schoolStructure()['g5a'];
    $section->update(['class_teacher_id' => StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active'])->id]);
    $this->actingAs($user)->get(route('admin.messaging.compose'))->assertOk()
        ->assertDontSee('aria-label="Sections of this page"', false);
});
