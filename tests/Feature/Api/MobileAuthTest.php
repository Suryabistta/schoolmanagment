<?php

use App\Enums\Role;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Mobile\MobileAuthService;
use App\Services\ModuleManager;
use App\Support\Totp;
use App\Tenancy\CurrentSchool;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** A guardian of [student] in the current school, with an app PIN. */
function parentWithPin(Student $student, string $phone = '9801234567', ?string $pin = '246810'): Guardian
{
    $guardian = Guardian::create(['name' => 'Ram Testkumar', 'phone' => $phone]);
    if ($pin !== null) {
        $guardian->forceFill(['app_pin' => Hash::make($pin)])->save();
    }
    $student->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $student->school_id]);

    return $guardian;
}

/** Signs in through the central (platform host) endpoint and returns the JSON response. */
function mobileLogin(string $login, string $secret)
{
    test()->actAsConsole();
    $response = test()->postJson('/api/v1/auth/login', ['login' => $login, 'secret' => $secret]);
    app('auth')->forgetGuards();

    return $response;
}

/** Portal call as a real request: no school preset, the host alone decides it. */
function portalGet(string $uri, ?string $token)
{
    app(CurrentSchool::class)->set(null);
    app('auth')->forgetGuards();

    return test()->withToken((string) $token)->getJson($uri);
}

beforeEach(function () {
    RateLimiter::clear('mobile-login');
    $this->s = schoolStructure();
    $this->day = today()->dayOfWeek + 1;
    $this->maths = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Mathematics', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
});

it('signs a parent in with phone and PIN and tells the app which school', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']), '9801234567', '246810');

    mobileLogin('+977 980-1234567', '246810')
        ->assertOk()
        ->assertJsonCount(1, 'data.accounts')
        ->assertJsonPath('data.accounts.0.role', 'guardian')
        ->assertJsonPath('data.accounts.0.name', 'Ram Testkumar')
        ->assertJsonPath('data.accounts.0.school.code', 'test')
        ->assertJsonPath('data.accounts.0.school.api_url', 'http://test.localhost/api/v1')
        ->assertJson(fn ($json) => $json->whereType('data.accounts.0.token', 'string')->etc());
});

it('rejects a wrong PIN, an unknown phone and a parent without app access the same way', function () {
    $student = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    parentWithPin($student, '9801234567', '246810');
    parentWithPin($student, '9812345678', null);

    foreach ([['9801234567', '000000'], ['9811111111', '246810'], ['9812345678', '246810']] as [$phone, $pin]) {
        mobileLogin($phone, $pin)->assertStatus(422)->assertJsonPath('message', 'Those details did not match. Check them and try again.');
    }
});

it('signs staff in with email and password, content editors included', function () {
    schoolAdmin(['email' => 'head@test.np', 'password' => 'secret-pass']);
    teacher(['email' => 'teacher@test.np', 'password' => 'secret-pass']);
    editor(['email' => 'editor@test.np', 'password' => 'secret-pass']);

    mobileLogin('head@test.np', 'secret-pass')->assertOk()->assertJsonPath('data.accounts.0.role', 'admin');
    mobileLogin('Teacher@Test.np', 'secret-pass')->assertOk()->assertJsonPath('data.accounts.0.role', 'teacher');
    // The owner decided editors get the app (notices and the website's inquiries; see PortalEditorTest).
    mobileLogin('editor@test.np', 'secret-pass')->assertOk()
        ->assertJsonPath('data.accounts.0.role', 'editor')
        ->assertJsonPath('data.accounts.0.subtitle', 'Content editor');
    mobileLogin('teacher@test.np', 'wrong')->assertStatus(422);
});

describe('staff who sign in with their mobile number', function () {
    it('signs a phone-only teacher in with their number, however it is written', function () {
        $teacher = teacher(['email' => null, 'phone' => '9841234567', 'password' => 'secret-pass']);

        mobileLogin('+977 984-1234567', 'secret-pass')
            ->assertOk()
            ->assertJsonCount(1, 'data.accounts')
            ->assertJsonPath('data.accounts.0.role', 'teacher')
            ->assertJsonPath('data.accounts.0.school.code', 'test');
        expect($teacher->tokens()->count())->toBe(1);
    });

    it('rejects a wrong password, a switched-off account and an account without the app the same way', function () {
        teacher(['email' => null, 'phone' => '9841234567', 'password' => 'secret-pass']);
        teacher(['email' => null, 'phone' => '9841234568', 'password' => 'secret-pass', 'is_active' => false]);
        platformOwner(['email' => null, 'phone' => '9841234569', 'password' => 'secret-pass']); // no school: the console only

        foreach ([['9841234567', 'wrong-pass'], ['9841234568', 'secret-pass'], ['9841234569', 'secret-pass']] as [$phone, $secret]) {
            mobileLogin($phone, $secret)->assertStatus(422)->assertJsonPath('message', 'Those details did not match. Check them and try again.');
        }
    });

    it('returns both accounts when a parent also teaches and the secret fits both', function () {
        parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']), '9801234567', 'same-secret');
        teacher(['email' => null, 'phone' => '9801234567', 'password' => 'same-secret']);

        $roles = collect(mobileLogin('9801234567', 'same-secret')->assertOk()->json('data.accounts'))->pluck('role')->sort()->values()->all();

        expect($roles)->toBe(['guardian', 'teacher']);
    });

    it('applies the staff rules to a number sign-in: two-factor code and no temporary password', function () {
        User::factory()->withTwoFactor()->create(['role' => Role::SchoolAdmin, 'email' => null, 'phone' => '9841234567', 'password' => 'secret-pass']);
        $new = teacher(['email' => null, 'phone' => '9841234568', 'password' => 'Temporary-pass-1', 'must_change_password' => true]);

        mobileLogin('9841234567', 'secret-pass')->assertUnprocessable()->assertJsonPath('reason', 'two_factor_required');
        mobileLogin('9841234568', 'Temporary-pass-1')->assertUnprocessable()->assertJsonPath('reason', 'password_change_required');
        expect($new->tokens()->count())->toBe(0);
    });

    it('only checks the picked school\'s staff when the app sends a school', function () {
        teacher(['email' => null, 'phone' => '9841234567', 'password' => 'secret-pass']);
        $other = $this->makeSchool('everest');
        $this->actAsSchool($other);
        teacher(['email' => null, 'phone' => '9841234567', 'password' => 'secret-pass']);
        test()->actAsConsole();

        test()->postJson('/api/v1/auth/login', ['login' => '9841234567', 'secret' => 'secret-pass', 'school' => 'everest'])
            ->assertOk()
            ->assertJsonCount(1, 'data.accounts')
            ->assertJsonPath('data.accounts.0.school.code', 'everest');
    });

    it('locks a staff number sign-in after repeated failures, however the number is written', function () {
        teacher(['email' => null, 'phone' => '9841234567', 'password' => 'secret-pass']);

        foreach (range(1, 5) as $attempt) {
            mobileLogin('9841234567', 'wrong-pass')->assertStatus(422);
        }

        mobileLogin('+977-984-1234567', 'secret-pass')->assertTooManyRequests();
    });
});

it('asks staff with two-factor sign-in for their authenticator code, once per code', function () {
    $head = User::factory()->withTwoFactor()->create(['role' => Role::SchoolAdmin, 'email' => 'head@test.np', 'password' => 'secret-pass']);
    $signIn = function (?string $code) {
        test()->actAsConsole();
        $response = test()->postJson('/api/v1/auth/login', array_filter(['login' => 'head@test.np', 'secret' => 'secret-pass', 'code' => $code]));
        app('auth')->forgetGuards();

        return $response;
    };

    $signIn(null)->assertUnprocessable()->assertJsonPath('errors.code.0', 'Enter the 6-digit code from your authenticator app.')
        ->assertJsonPath('reason', 'two_factor_required');
    $signIn('000000')->assertUnprocessable()->assertJsonValidationErrors('code')->assertJsonPath('reason', 'two_factor_invalid');
    expect($head->tokens()->count())->toBe(0);

    $code = Totp::code(UserFactory::TWO_FACTOR_SECRET, Totp::timeStep());
    $signIn($code)->assertOk()->assertJsonPath('data.accounts.0.role', 'admin');
    $signIn($code)->assertUnprocessable()->assertJsonValidationErrors('code'); // a used code never works twice
    expect($head->tokens()->count())->toBe(1);
});

it('counts wrong authenticator codes towards the sign-in lockout', function () {
    User::factory()->withTwoFactor()->create(['role' => Role::Teacher, 'email' => 'teacher@test.np', 'password' => 'secret-pass']);
    test()->actAsConsole();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/auth/login', ['login' => 'teacher@test.np', 'secret' => 'secret-pass', 'code' => '000000'])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', ['login' => 'teacher@test.np', 'secret' => 'secret-pass', 'code' => Totp::code(UserFactory::TWO_FACTOR_SECRET, Totp::timeStep())])
        ->assertTooManyRequests();
});

it('refuses an app sign-in with a temporary password until it is changed on the website', function () {
    $teacher = teacher(['email' => 'new@test.np', 'password' => 'Temporary-pass-1', 'must_change_password' => true]);

    mobileLogin('new@test.np', 'Temporary-pass-1')->assertUnprocessable()
        ->assertJsonPath('errors.login.0', 'Set a new password on the school website first, then sign in to the app.')
        ->assertJsonPath('reason', 'password_change_required')
        ->assertJsonPath('website_url', $teacher->school->url('admin/login'));
    expect($teacher->tokens()->count())->toBe(0);

    $teacher->forceFill(['must_change_password' => false])->save();
    mobileLogin('new@test.np', 'Temporary-pass-1')->assertOk();
});

it('returns one account per school for a parent with children in two schools', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']), '9801234567', '246810');

    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    $s2 = schoolStructure();
    parentWithPin(makeStudent('Gita', $s2['g5a'], $s2['year']), '9801234567', '246810');

    $codes = collect(mobileLogin('9801234567', '246810')->assertOk()->json('data.accounts'))->pluck('school.code')->sort()->values()->all();
    expect($codes)->toBe(['everest', 'test']);
});

it('skips schools that have the app switched off', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']));
    app(ModuleManager::class)->override($this->school, 'api', false);

    mobileLogin('9801234567', '246810')->assertStatus(422);
});

it('locks sign-in after repeated failures', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']));

    foreach (range(1, 5) as $_) {
        mobileLogin('9801234567', '111111')->assertStatus(422);
    }
    mobileLogin('9801234567', '246810')->assertStatus(429)->assertHeader('Retry-After');
});

it('locks an account after repeated failures from many addresses', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']));

    foreach (range(1, 15) as $i) {
        test()->actAsConsole();
        test()->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])->postJson('/api/v1/auth/login', ['login' => '9801234567', 'secret' => '111111'])->assertStatus(422);
    }
    test()->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->postJson('/api/v1/auth/login', ['login' => '9801234567', 'secret' => '246810'])->assertStatus(429);
});

it('shares one lockout between different spellings of the same phone', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']));

    foreach (['9801234567', '980 1234567', '+977-9801234567', '980.123.4567', '(980) 123-4567'] as $spelling) {
        mobileLogin($spelling, '111111')->assertStatus(422);
    }
    mobileLogin('+977 980 123 4567', '246810')->assertStatus(429)->assertHeader('Retry-After');
});

it('shares the per-account lockout between spellings sent from many addresses', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']));
    test()->actAsConsole();

    foreach (range(1, 15) as $i) {
        test()->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])
            ->postJson('/api/v1/auth/login', ['login' => substr_replace('9801234567', str_repeat(' ', $i % 4 + 1), $i % 9 + 1, 0), 'secret' => '111111'])
            ->assertStatus(422);
    }
    test()->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->postJson('/api/v1/auth/login', ['login' => '+9779801234567', 'secret' => '246810'])->assertStatus(429);
});

it('only checks the picked school\'s parent when the app sends a school', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']), '9801234567', '246810');
    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    $s2 = schoolStructure();
    parentWithPin(makeStudent('Gita', $s2['g5a'], $s2['year']), '9801234567', '246810');
    test()->actAsConsole();

    test()->postJson('/api/v1/auth/login', ['login' => '9801234567', 'secret' => '246810', 'school' => 'everest'])
        ->assertOk()
        ->assertJsonCount(1, 'data.accounts')
        ->assertJsonPath('data.accounts.0.school.code', 'everest');
});

it('checks at most five accounts for a phone shared by many schools', function () {
    foreach (['one', 'two', 'three', 'four', 'five', 'six'] as $code) {
        $this->actAsSchool($this->makeSchool($code));
        $s = schoolStructure();
        parentWithPin(makeStudent('Sita', $s['g5a'], $s['year']), '9801234567', '246810');
    }

    mobileLogin('9801234567', '246810')->assertOk()->assertJsonCount(MobileAuthService::MAX_CANDIDATES, 'data.accounts');
});

it('counts pending gate passes and hides stats of modules the school does not use', function () {
    schoolAdmin(['email' => 'head@test.np', 'password' => 'secret-pass']);
    app(ModuleManager::class)->override($this->school, 'hostel', false);

    $token = mobileLogin('head@test.np', 'secret-pass')->json('data.accounts.0.token');
    $this->actAsSchool($this->school);

    portalGet('/api/v1/portal/overview', $token)
        ->assertOk()
        ->assertJsonPath('data.stats.pending_outpasses', 0)
        ->assertJsonMissingPath('data.stats.total_hostel_rooms');
});

it('refuses the portal without a token and with another school\'s token', function () {
    parentWithPin(makeStudent('Sita', $this->s['g5a'], $this->s['year']));
    $token = mobileLogin('9801234567', '246810')->json('data.accounts.0.token');

    $this->actAsSchool($this->school);
    $this->getJson('/api/v1/portal/overview')->assertUnauthorized();

    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    portalGet('/api/v1/portal/overview', $token)->assertUnauthorized();
});

it('shows a parent only their own child\'s routine and homework', function () {
    $mine = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $other = makeStudent('Mina', $this->s['g5b'], $this->s['year']);
    parentWithPin($mine);
    $base = ['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'subject_id' => $this->maths->id, 'day_of_week' => $this->day, 'period_number' => 1, 'starts_at' => '10:00', 'ends_at' => '10:45'];
    TimetableSlot::create([...$base, 'section_id' => $this->s['g5a']->id, 'room_no' => 'A-1']);
    TimetableSlot::create([...$base, 'section_id' => $this->s['g5b']->id, 'room_no' => 'B-1']);
    $teacher = StaffMember::create(['name' => 'Hari Sir', 'status' => 'active']);
    $hw = ['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'subject_id' => $this->maths->id, 'staff_id' => $teacher->id, 'description' => 'Exercise 3', 'assigned_on' => today(), 'due_on' => today()->addDays(2)];
    Homework::create([...$hw, 'section_id' => $this->s['g5a']->id, 'title' => 'Fractions A']);
    Homework::create([...$hw, 'section_id' => $this->s['g5b']->id, 'title' => 'Fractions B']);

    $token = mobileLogin('9801234567', '246810')->json('data.accounts.0.token');
    $this->actAsSchool($this->school);

    portalGet('/api/v1/portal/overview', $token)
        ->assertOk()
        ->assertJsonPath('data.role', 'guardian')
        ->assertJsonPath('data.student.name', $mine->fullName())
        ->assertJsonCount(1, 'data.today_routine')
        ->assertJsonPath('data.today_routine.0.room_no', 'A-1')
        ->assertJsonCount(1, 'data.recent_homework')
        ->assertJsonPath('data.recent_homework.0.title', 'Fractions A')
        ->assertJsonPath('data.stats', []);

    portalGet('/api/v1/portal/overview?student='.$other->id, $token)->assertForbidden();
});

it('shows a teacher only their own periods and homework', function () {
    $me = teacher(['email' => 'teacher@test.np', 'password' => 'secret-pass']);
    $mine = StaffMember::create(['name' => 'Me', 'user_id' => $me->id, 'status' => 'active']);
    $colleague = StaffMember::create(['name' => 'Colleague', 'status' => 'active']);
    $base = ['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'subject_id' => $this->maths->id, 'day_of_week' => $this->day, 'starts_at' => '10:00', 'ends_at' => '10:45'];
    TimetableSlot::create([...$base, 'section_id' => $this->s['g5a']->id, 'period_number' => 1, 'staff_id' => $mine->id]);
    TimetableSlot::create([...$base, 'section_id' => $this->s['g5b']->id, 'period_number' => 2, 'staff_id' => $colleague->id]);

    $token = mobileLogin('teacher@test.np', 'secret-pass')->json('data.accounts.0.token');
    $this->actAsSchool($this->school);

    portalGet('/api/v1/portal/overview', $token)
        ->assertOk()
        ->assertJsonPath('data.role', 'teacher')
        ->assertJsonCount(1, 'data.today_routine')
        ->assertJsonPath('data.today_routine.0.section', 'A');
});

it('gives admins school-wide counts and lets anyone sign out', function () {
    schoolAdmin(['email' => 'head@test.np', 'password' => 'secret-pass']);
    makeStudent('Sita', $this->s['g5a'], $this->s['year']);

    $token = mobileLogin('head@test.np', 'secret-pass')->json('data.accounts.0.token');
    $this->actAsSchool($this->school);

    portalGet('/api/v1/portal/overview', $token)
        ->assertOk()
        ->assertJsonPath('data.role', 'admin')
        ->assertJsonPath('data.stats.total_students', 1);

    app(CurrentSchool::class)->set(null);
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    app('auth')->forgetGuards();
    portalGet('/api/v1/portal/overview', $token)->assertUnauthorized();
});

it('lets a school admin issue and revoke a parent\'s app PIN', function () {
    $student = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $guardian = parentWithPin($student, '9801234567', null);
    $admin = schoolAdmin();

    $response = $this->actingAs($admin)->post(route('admin.guardians.app-pin', [$student, $guardian]));
    $response->assertRedirect(route('admin.students.show', $student));
    preg_match('/: (\d{6})\./', session('success'), $m);
    expect($m[1] ?? null)->not->toBeNull();

    mobileLogin('9801234567', $m[1])->assertOk();

    $this->actAsSchool($this->school);
    $this->actingAs($admin)->delete(route('admin.guardians.app-pin.destroy', [$student, $guardian]))->assertRedirect();
    expect($guardian->fresh()->hasAppAccess())->toBeFalse()
        ->and($guardian->tokens()->count())->toBe(0);
});

it('does not let teachers issue app PINs', function () {
    $student = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $guardian = parentWithPin($student, '9801234567', null);

    $this->actingAs(teacher())->post(route('admin.guardians.app-pin', [$student, $guardian]))->assertForbidden();
});

it('signs accountants in and shows them the money overview, not to teachers', function () {
    accountant(['email' => 'acc@test.np', 'password' => 'secret-pass']);
    $token = mobileLogin('acc@test.np', 'secret-pass')->assertOk()->assertJsonPath('data.accounts.0.role', 'accountant')->json('data.accounts.0.token');
    $this->actAsSchool($this->school);
    portalGet('/api/v1/portal/accounts', $token)->assertOk()->assertJsonStructure(['data' => ['today', 'this_month', 'outstanding', 'by_class', 'recent']]);

    teacher(['email' => 't@test.np', 'password' => 'secret-pass']);
    $t = mobileLogin('t@test.np', 'secret-pass')->json('data.accounts.0.token');
    $this->actAsSchool($this->school);
    portalGet('/api/v1/portal/accounts', $t)->assertForbidden();
});
