<?php

use App\Models\StaffMember;
use App\Models\StudentOutpass;

it('keeps teachers to gate passes of their own sections, and timetables away from accountants', function () {
    $s = schoolStructure();
    $mine = makeStudent('Sita', $s['g5a'], $s['year']);
    $other = makeStudent('Mina', $s['g5b'], $s['year']);
    $user = teacher();
    $staff = StaffMember::create(['name' => 'T', 'user_id' => $user->id, 'status' => 'active']);
    $s['g5a']->update(['class_teacher_id' => $staff->id]);
    $base = ['pass_type' => 'medical', 'reason' => 'Doctor', 'departure_at' => now(), 'expected_return_at' => now()->addHours(2)];

    $this->actingAs($user)->get(route('admin.outpass.create'))->assertOk();
    $this->actingAs($user)->getJson(route('admin.students.search', ['for' => 'outpass', 'q' => 'Testkumar']))
        ->assertOk()->assertJsonPath('results.*.name', ['Sita Testkumar']);
    $this->actingAs($user)->post(route('admin.outpass.store'), [...$base, 'student_id' => $other->id])->assertForbidden();
    $this->actingAs($user)->post(route('admin.outpass.store'), [...$base, 'student_id' => $mine->id])->assertRedirect();

    $theirs = StudentOutpass::create([...$base, 'student_id' => $other->id, 'status' => 'approved', 'approved_by' => schoolAdmin()->id]);
    $this->actingAs($user)->get(route('admin.outpass.slip', $theirs))->assertForbidden();
    $this->actingAs($user)->get(route('admin.outpass.index'))->assertOk()->assertDontSee('Mina');

    $this->actingAs(accountant())->get(route('admin.timetable.index'))->assertForbidden();
    $inactive = schoolAdmin(['is_active' => false]);
    expect($inactive->can('manage-settings'))->toBeFalse();
});
