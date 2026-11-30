<?php

use App\Enums\Role;
use App\Mail\AccountInvitation;
use App\Models\SmsLog;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

function staffForm(array $overrides = []): array
{
    return ['name' => 'Gita Sharma', 'designation' => 'Teacher', 'status' => 'active', ...$overrides];
}

function staffCsv(array $rows): UploadedFile
{
    return UploadedFile::fake()->createWithContent('staff.csv', implode("\n", array_map(fn ($r) => implode(',', $r), $rows))."\n");
}

it('gives a new staff member a login and emails them the sign-in link', function () {
    Mail::fake();

    $this->actingAs(schoolAdmin())->post(route('admin.staff.store'), staffForm([
        'email' => 'gita@example.com', 'login' => 'new', 'login_role' => 'teacher', 'login_setup' => 'invite',
    ]))->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success', 'Gita Sharma added. A sign-in account was made. A sign-in link was sent by email.');

    $staff = StaffMember::sole();
    expect($staff->user->email)->toBe('gita@example.com')
        ->and($staff->user->role)->toBe(Role::Teacher)
        ->and($staff->user->name)->toBe('Gita Sharma');
    Mail::assertQueued(AccountInvitation::class, fn (AccountInvitation $mail) => $mail->hasTo('gita@example.com'));
});

it('gives an existing staff member a phone login with a temporary password', function () {
    $staff = StaffMember::create(['name' => 'Hari Thapa', 'phone' => '9841234567', 'status' => 'active']);

    $this->actingAs(schoolAdmin())->put(route('admin.staff.update', $staff), staffForm([
        'name' => 'Hari Thapa', 'phone' => '9841234567', 'login' => 'new', 'login_role' => 'accountant', 'login_setup' => 'temporary', 'login_password' => 'TempPass1234',
    ]))->assertRedirect(route('admin.staff.index'));

    $user = $staff->fresh()->user;
    expect($user->phone)->toBe('9841234567')
        ->and($user->email)->toBeNull()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->role)->toBe(Role::Accountant);
});

it('needs an email or a mobile number for a new login', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.staff.store'), staffForm(['phone' => '01-5550000', 'login' => 'new', 'login_role' => 'teacher', 'login_setup' => 'invite']))
        ->assertSessionHasErrors(['phone' => 'Enter a Nepali mobile number, e.g. 9841234567. A landline cannot be used to sign in.']);

    expect(StaffMember::count())->toBe(0)->and(User::where('role', 'teacher')->count())->toBe(0);
});

it('refuses a login with a mobile number another account of the school already uses', function () {
    teacher(['phone' => '9841234567']);

    $this->actingAs(schoolAdmin())->post(route('admin.staff.store'), staffForm(['phone' => '984-1234567', 'login' => 'new', 'login_role' => 'teacher', 'login_setup' => 'invite']))
        ->assertSessionHasErrors(['phone' => 'Another account in this school already signs in with this mobile number.']);
});

it('does not say that a new login\'s email belongs to platform staff', function () {
    platformOwner(['email' => 'owner@example.com']);

    $this->actingAs(schoolAdmin())->post(route('admin.staff.store'), staffForm(['email' => 'owner@example.com', 'login' => 'new', 'login_role' => 'teacher', 'login_setup' => 'invite']))
        ->assertSessionHasErrors(['email' => 'This email can\'t be used. Use another address or ask platform support.']);

    expect(StaffMember::count())->toBe(0);
});

it('does not say in an import that a login\'s email belongs to another school', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => teacher(['email' => 'theirs@example.com']));

    $this->actingAs(schoolAdmin())->post(route('admin.staff.import.store'), ['file' => staffCsv([
        ['name', 'email', 'login_role'],
        ['Gita Sharma', 'theirs@example.com', 'teacher'],
    ])])->assertSessionHas('import_errors', ['Row 2: theirs@example.com can\'t be used. Use another address or ask platform support.']);

    expect(StaffMember::count())->toBe(0);
});

it('keeps a plain staff record without a login', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.staff.store'), staffForm(['login' => 'none', 'user_id' => teacher()->id]))
        ->assertRedirect(route('admin.staff.index'));

    expect(StaffMember::sole()->user_id)->toBeNull();
});

it('makes logins from the login_role column of a staff import and sends their links', function () {
    Mail::fake();

    $this->actingAs(schoolAdmin())->post(route('admin.staff.import.store'), ['file' => staffCsv([
        ['name', 'phone', 'email', 'login_role'],
        ['Gita Sharma', '', 'gita@example.com', 'teacher'],
        ['Hari Thapa', '9841234567', '', 'accountant'],
        ['Ram Driver', '', '', ''],
    ])])->assertRedirect(route('admin.staff.index'))
        ->assertSessionHas('success', 'Imported 3 staff. 2 sign-in accounts were made and sent their sign-in links.');

    expect(StaffMember::whereNotNull('user_id')->count())->toBe(2)
        ->and(User::firstWhere('email', 'gita@example.com')->role)->toBe(Role::Teacher)
        ->and(User::firstWhere('phone', '9841234567')->role)->toBe(Role::Accountant)
        ->and(SmsLog::where('purpose', 'account_invitation')->where('recipient_phone', '9841234567')->exists())->toBeTrue();
    Mail::assertQueued(AccountInvitation::class, 1);
});

it('rejects the whole staff import when a new login cannot be made', function () {
    app(ModuleManager::class)->override(current_school(), 'messaging', false);
    teacher(['email' => 'taken@example.com']);

    $this->actingAs(schoolAdmin())->post(route('admin.staff.import.store'), ['file' => staffCsv([
        ['name', 'phone', 'email', 'login_role', 'login_email'],
        ['Gita Sharma', '', 'taken@example.com', 'teacher', ''],
        ['Hari Thapa', '9841234567', '', 'teacher', ''],
        ['Sita Rai', '', 'sita@example.com', 'principal', ''],
        ['Maya Gurung', '', 'maya@example.com', 'teacher', 'taken@example.com'],
    ])])->assertSessionHas('import_errors', [
        'Row 2: taken@example.com already has a sign-in account.',
        'Row 3: SMS is not set up, so a phone-only login cannot get its sign-in link. Add an email.',
        'Row 4: login_role must be one of: school_admin, editor, teacher, accountant.',
        'Row 5: use login_email (link an existing account) or login_role (make a new one), not both.',
    ]);

    expect(StaffMember::count())->toBe(0)->and(User::count())->toBe(2);
});

it('signs a staff member with a landline in with their email', function () {
    Mail::fake();

    $this->actingAs(schoolAdmin())->post(route('admin.staff.store'), staffForm([
        'phone' => '01-5550000', 'email' => 'gita@example.com', 'login' => 'new', 'login_role' => 'teacher', 'login_setup' => 'invite',
    ]))->assertSessionHasNoErrors();

    expect(StaffMember::sole()->phone)->toBe('015550000')
        ->and(StaffMember::sole()->user->phone)->toBeNull()
        ->and(StaffMember::sole()->user->email)->toBe('gita@example.com');
});
