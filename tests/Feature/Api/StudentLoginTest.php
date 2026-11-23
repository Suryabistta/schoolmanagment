<?php

use App\Tenancy\CurrentSchool;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->student = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->other = makeStudent('Mina', $this->s['g5b'], $this->s['year'], 1);
});

it('lets an admin give a student app access, and the student sign in to their own data only', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.students.app-pin', $this->student))->assertRedirect();
    preg_match('/: (\d{6})\./', session('success'), $m);

    $this->actAsConsole();
    $account = $this->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => $m[1]])
        ->assertOk()
        ->assertJsonPath('data.accounts.0.role', 'student')
        ->assertJsonPath('data.accounts.0.name', $this->student->fullName())
        ->json('data.accounts.0');

    $this->actAsSchool($this->school);
    app(CurrentSchool::class)->set(null);
    app('auth')->forgetGuards();
    $this->withToken($account['token'])->getJson('/api/v1/portal/overview')
        ->assertOk()
        ->assertJsonPath('data.role', 'student')
        ->assertJsonPath('data.student.id', $this->student->id);

    app('auth')->forgetGuards();
    $this->withToken($account['token'])->getJson('/api/v1/portal/attendance?student='.$this->other->id)->assertForbidden();
    app('auth')->forgetGuards();
    $this->withToken($account['token'])->postJson('/api/v1/portal/leave', ['from_date' => today()->toDateString(), 'to_date' => today()->toDateString(), 'reason' => 'x'])
        ->assertForbidden(); // parents request leave
});

it('does not sign in students without app access or with the wrong PIN', function () {
    $this->actAsConsole();
    $this->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => '123456'])->assertStatus(422);
});
