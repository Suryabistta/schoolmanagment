<?php

use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->student = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->other = makeStudent('Mina', $this->s['g5b'], $this->s['year'], 1);
});

it('lets an admin give a student app access, and the student sign in to their own data only', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.students.app-pin', $this->student))->assertRedirect();
    preg_match('/: (\d{6})\./', session('success'), $m);

    $this->actAsConsole();
    $account = $this->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => $m[1], 'school' => 'test'])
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
    $this->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => '123456', 'school' => 'test'])->assertStatus(422);
});

it('returns 422 asking for the school when an admission number comes without one', function (string $admissionNo) {
    $this->student->forceFill(['admission_no' => $admissionNo, 'app_pin' => Hash::make('135790')])->save();
    $this->actAsConsole();

    $this->postJson('/api/v1/auth/login', ['login' => $admissionNo, 'secret' => '135790'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['school' => 'Choose your school to sign in with an admission number.']);
})->with(['generated format, which also reads as a landline' => '2083-0001', 'with letters' => 'KTM/45']);

it('asks for the school in Nepali when the app is in Nepali', function () {
    $this->actAsConsole();

    $this->withHeader('Accept-Language', 'ne')->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => '135790'])
        ->assertJsonValidationErrors(['school' => 'भर्ना नम्बरबाट साइन इन गर्न आफ्नो विद्यालय छान्नुहोस्।']);
});

it('signs a student in only at the school they picked, though another school has the same admission number and PIN', function () {
    $this->student->forceFill(['app_pin' => Hash::make('135790')])->save();
    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    $s2 = schoolStructure();
    $twin = makeStudent('Gita', $s2['g5a'], $s2['year'], 1);
    $twin->forceFill(['app_pin' => Hash::make('135790')])->save();
    expect($twin->admission_no)->toBe($this->student->admission_no);
    $this->actAsConsole();

    $this->postJson('/api/v1/auth/login', ['login' => $twin->admission_no, 'secret' => '135790', 'school' => 'EVEREST'])
        ->assertOk()
        ->assertJsonCount(1, 'data.accounts')
        ->assertJsonPath('data.accounts.0.name', $twin->fullName())
        ->assertJsonPath('data.accounts.0.school.code', 'everest');
    expect($this->student->tokens()->count())->toBe(0);
});

it('rejects an unknown school code exactly like wrong details', function () {
    $this->student->forceFill(['app_pin' => Hash::make('135790')])->save();
    $this->actAsConsole();

    $this->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => '135790', 'school' => 'nowhere'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['login' => 'Those details did not match. Check them and try again.']);
});

it('refuses a student\'s token once the student is no longer active', function () {
    $this->student->forceFill(['app_pin' => Hash::make('135790')])->save();
    $this->actAsConsole();
    $token = $this->postJson('/api/v1/auth/login', ['login' => $this->student->admission_no, 'secret' => '135790', 'school' => 'test'])->json('data.accounts.0.token');
    $this->actAsSchool($this->school);
    $this->student->update(['status' => 'left']);

    app(CurrentSchool::class)->set(null);
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
});
