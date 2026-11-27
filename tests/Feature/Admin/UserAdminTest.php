<?php

use App\Enums\Role;
use App\Mail\SignInEmailChanged;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = schoolAdmin(['name' => 'Head Admin']);
    $this->actingAs($this->admin);
});

it('lists only this school\'s users', function () {
    editor(['name' => 'Our Editor']);
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => User::factory()->create(['name' => 'Their Editor', 'role' => Role::Editor]));
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/users')->assertOk()->assertSee('Our Editor')->assertDontSee('Their Editor');
});

it('creates an editor who can then sign in', function () {
    $this->post('/admin/users', ['name' => 'New Editor', 'email' => 'new@example.com', 'role' => 'editor', 'password' => 'StrongPass123'])
        ->assertRedirect('/admin/users');

    $user = User::firstWhere('email', 'new@example.com');
    expect($user->school_id)->toBe($this->school->id)->and($user->role)->toBe(Role::Editor);

    auth()->logout();
    $this->post('/admin/login', ['email' => 'new@example.com', 'password' => 'StrongPass123'])->assertRedirect('/admin');
});

it('cannot create platform owners or duplicate emails', function () {
    platformOwner(['email' => 'owner@example.com']);

    $this->post('/admin/users', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'platform_owner', 'password' => 'StrongPass123'])->assertSessionHasErrors('role');
    $this->post('/admin/users', ['name' => 'X', 'email' => 'owner@example.com', 'role' => 'editor', 'password' => 'StrongPass123'])->assertSessionHasErrors('email');
});

it('deactivates a user, which signs them out', function () {
    $editor = editor();

    $this->put("/admin/users/{$editor->id}", ['name' => $editor->name, 'email' => $editor->email, 'role' => 'editor', 'is_active' => 0])->assertSessionHasNoErrors();
    expect($editor->fresh()->is_active)->toBeFalse();

    $this->actingAs($editor->fresh())->get('/admin')->assertRedirect('/admin/login');
});

it('ends a deactivated user\'s sign-ins, so reactivating them revives none', function () {
    config(['session.driver' => 'database']);
    $teacher = teacher();
    $token = $teacher->createToken('mobile', ['portal'])->plainTextToken;
    DB::table('sessions')->insert(['id' => str_repeat('t', 40), 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    $form = ['name' => $teacher->name, 'email' => $teacher->email, 'role' => 'teacher'];

    $this->put("/admin/users/{$teacher->id}", [...$form, 'is_active' => 0])->assertRedirect('/admin/users');
    $this->put("/admin/users/{$teacher->id}", [...$form, 'is_active' => 1])->assertRedirect('/admin/users');

    expect($teacher->tokens()->count())->toBe(0);
    $this->assertDatabaseMissing('sessions', ['user_id' => $teacher->id]);
    app(CurrentSchool::class)->set(null);
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

it('protects the last active school admin and the current user', function () {
    $this->put("/admin/users/{$this->admin->id}", ['name' => 'Head Admin', 'email' => $this->admin->email, 'role' => 'editor', 'is_active' => 1])
        ->assertSessionHasErrors('role');

    $second = schoolAdmin();
    $this->put("/admin/users/{$second->id}", ['name' => $second->name, 'email' => $second->email, 'role' => 'editor', 'is_active' => 1])
        ->assertSessionHasNoErrors(); // another admin remains (me)
});

it('sends a reset link, queued with the link made on the school\'s host', function () {
    Notification::fake();
    $editor = editor();

    $this->post("/admin/users/{$editor->id}/send-reset")->assertSessionHas('success');
    Notification::assertSentTo($editor, ResetPasswordLink::class, fn (ResetPasswordLink $notification) => str_starts_with($notification->url, 'http://test.localhost/admin/reset-password/'));
});

it('tells the old address when an admin changes someone\'s sign-in email, in that person\'s language', function () {
    Mail::fake();
    $teacher = teacher(['name' => 'Gita Sharma', 'email' => 'old@example.com', 'locale' => 'ne']);

    $this->put("/admin/users/{$teacher->id}", ['name' => 'Gita Sharma', 'email' => 'new@example.com', 'role' => 'teacher', 'is_active' => 1])
        ->assertRedirect(route('admin.users.index'));

    Mail::assertQueued(SignInEmailChanged::class, fn (SignInEmailChanged $mail) => $mail->hasTo('old@example.com')
        && ! $mail->hasTo('new@example.com')
        && $mail->locale === 'ne'
        && $mail->changedByAdmin
        && $mail->personName === 'Gita Sharma');
});

it('sends no email-changed notice when the email stays the same or the account had none', function () {
    Mail::fake();
    $teacher = teacher(['email' => 'same@example.com']);
    $phoneOnly = teacher(['email' => null, 'phone' => '9841234567']);

    $this->put("/admin/users/{$teacher->id}", ['name' => 'Renamed', 'email' => 'same@example.com', 'role' => 'teacher', 'is_active' => 1])->assertSessionHasNoErrors();
    $this->put("/admin/users/{$phoneOnly->id}", ['name' => $phoneOnly->name, 'email' => 'first@example.com', 'phone' => '9841234567', 'role' => 'teacher', 'is_active' => 1])->assertSessionHasNoErrors();

    Mail::assertNotQueued(SignInEmailChanged::class);
});

it('says in the email-changed notice that a school admin made the change', function () {
    $html = (new SignInEmailChanged('Test School', 'Gita Sharma', changedByAdmin: true))->render();

    expect($html)->toContain('A school admin made this change.')
        ->not->toContain('If you made this change, you can ignore this email.');
});

it('forbids editors from managing users or reading the activity log', function () {
    $this->actingAs(editor());

    $this->get('/admin/users')->assertForbidden();
    $this->post('/admin/users', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'school_admin', 'password' => 'StrongPass123'])->assertForbidden();
    $this->put("/admin/users/{$this->admin->id}", ['name' => 'Hacked', 'email' => $this->admin->email, 'role' => 'editor'])->assertForbidden();
    $this->get('/admin/activity')->assertForbidden();
});

it('cannot edit another school\'s user', function () {
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => User::factory()->create(['role' => Role::SchoolAdmin]));
    app(CurrentSchool::class)->set($this->school);

    $this->get("/admin/users/{$theirs->id}/edit")->assertNotFound();
    $this->put("/admin/users/{$theirs->id}", ['name' => 'Hacked', 'email' => 'h@example.com', 'role' => 'editor'])->assertNotFound();
});

it('lets anyone update their own details and password', function () {
    $this->actingAs($editor = editor());

    $this->put('/admin/profile', ['name' => 'Renamed', 'email' => 'renamed@example.com', 'current_password_for_email' => 'password'])->assertSessionHasNoErrors();
    expect($editor->fresh()->name)->toBe('Renamed');

    $this->put('/admin/profile/password', ['current_password' => 'wrong', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertSessionHasErrors('current_password');
    $this->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('NewPassword123', $editor->fresh()->password))->toBeTrue();
});

it('signs you out of other browsers and the app when you change your password, but keeps this session', function () {
    config(['session.driver' => 'database']);
    $editor = editor();
    $editor->createToken('mobile', ['portal']);
    [$here, $elsewhere] = [str_repeat('h', 40), str_repeat('e', 40)];
    DB::table('sessions')->insert([
        ['id' => $here, 'user_id' => $editor->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => $elsewhere, 'user_id' => $editor->id, 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    $this->actingAs($editor)->withCookie(config('session.cookie'), $here)
        ->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertRedirect();

    expect(Hash::check('NewPassword123', $editor->fresh()->password))->toBeTrue()
        ->and($editor->tokens()->count())->toBe(0);
    $this->assertDatabaseHas('sessions', ['id' => $here]);
    $this->assertDatabaseMissing('sessions', ['id' => $elsewhere]);
});

it('shows this school\'s activity only', function () {
    $this->post('/admin/news', ['title' => 'Logged article', 'status' => 'draft']);
    AuditLog::create(['school_id' => $this->makeSchool('other')->id, 'action' => 'secret.thing']);
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/activity')->assertOk()->assertSee('News article created')->assertDontSee('Secret thing');
    $this->get('/admin/activity?area=news_article')->assertOk()->assertSee('News article created');
});

it('shows a module-aware dashboard', function () {
    $this->post('/admin/notices', ['title' => 'Something happened', 'status' => 'draft']);

    $this->get('/admin')->assertOk()->assertSee('Post a notice')->assertSee('Recent activity');

    app(ModuleManager::class)->override($this->school, 'notices', false);
    $this->get('/admin')->assertOk()->assertDontSee('Post a notice')->assertDontSee('Active notices');
});

it('finds users by name, email or mobile, and by role', function () {
    teacher(['name' => 'Gita Sharma', 'email' => 'gita@example.com', 'phone' => '9841234567']);
    accountant(['name' => 'Hari Thapa']);

    $this->get('/admin/users?q=984-1234567')->assertOk()->assertSee('Gita Sharma')->assertDontSee('Hari Thapa');
    $this->get('/admin/users?role=accountant')->assertOk()->assertSee('Hari Thapa')->assertDontSee('Gita Sharma');
});

it('does not tell a school admin that an email belongs to another school', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => teacher(['email' => 'theirs@example.com']));

    $this->post('/admin/users', ['name' => 'Gita Sharma', 'email' => 'theirs@example.com', 'role' => 'teacher', 'password_setup' => 'temporary', 'password' => 'StrongPass123'])
        ->assertSessionHasErrors(['email' => 'This email can\'t be used. Use another address or ask platform support.']);

    expect(User::where('name', 'Gita Sharma')->exists())->toBeFalse();
});

it('says an email is in use when this school already has it', function () {
    editor(['email' => 'ours@example.com']);

    $this->post('/admin/users', ['name' => 'Gita Sharma', 'email' => 'ours@example.com', 'role' => 'teacher', 'password_setup' => 'temporary', 'password' => 'StrongPass123'])
        ->assertSessionHasErrors(['email' => 'Another account in this school already signs in with this email.']);
});

it('needs an email or a mobile number for an account', function () {
    $this->post('/admin/users', ['name' => 'No Contact', 'role' => 'teacher', 'password_setup' => 'temporary', 'password' => 'StrongPass123'])
        ->assertSessionHasErrors(['email' => 'Enter an email or a mobile number, so the person can sign in.']);
});
