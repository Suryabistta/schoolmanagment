<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Auth\Notifications\ResetPassword;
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

it('protects the last active school admin and the current user', function () {
    $this->put("/admin/users/{$this->admin->id}", ['name' => 'Head Admin', 'email' => $this->admin->email, 'role' => 'editor', 'is_active' => 1])
        ->assertSessionHasErrors('role');

    $second = schoolAdmin();
    $this->put("/admin/users/{$second->id}", ['name' => $second->name, 'email' => $second->email, 'role' => 'editor', 'is_active' => 1])
        ->assertSessionHasNoErrors(); // another admin remains (me)
});

it('sends a reset link', function () {
    Notification::fake();
    $editor = editor();

    $this->post("/admin/users/{$editor->id}/send-reset")->assertSessionHas('success');
    Notification::assertSentTo($editor, ResetPassword::class);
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

    $this->put('/admin/profile', ['name' => 'Renamed', 'email' => 'renamed@example.com'])->assertSessionHasNoErrors();
    expect($editor->fresh()->name)->toBe('Renamed');

    $this->put('/admin/profile/password', ['current_password' => 'wrong', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertSessionHasErrors('current_password');
    $this->put('/admin/profile/password', ['current_password' => 'password', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('NewPassword123', $editor->fresh()->password))->toBeTrue();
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
