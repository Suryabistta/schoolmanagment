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
        ->assertSee(route('admin.messaging.compose'))->assertSee('Send an SMS to your class&#039;s parents', false)
        ->assertDontSee(route('admin.messaging.index').'"', false);
    $this->actingAs(teacher())->get('/admin')->assertDontSee(route('admin.messaging.compose'));
});
