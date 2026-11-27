<?php

use App\Models\AuditLog;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('shows the login page', function () {
    $this->get('/admin/login')->assertOk()->assertSee('Sign in');
});

it('redirects guests away from admin pages', function (string $uri) {
    $this->get($uri)->assertRedirect('/admin/login');
})->with(['/admin', '/admin/settings']);

it('logs in an active user and records it', function () {
    $user = editor(['email' => 'staff@example.com']);

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull()
        ->and(AuditLog::where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('rejects a wrong password', function () {
    editor(['email' => 'staff@example.com']);

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not let a deactivated user log in', function () {
    editor(['email' => 'old@example.com', 'is_active' => false]);

    $this->post('/admin/login', ['email' => 'old@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('signs out a user deactivated during their session', function () {
    $user = editor();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get('/admin')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('locks out repeated failed logins', function () {
    editor(['email' => 'staff@example.com']);

    foreach (range(1, 5) as $_) {
        $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'wrong']);
    }

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('logs out', function () {
    $this->actingAs(editor())->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('sends a reset link that points to the admin reset page', function () {
    Notification::fake();
    $user = editor();

    $this->post('/admin/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
        expect($n->toMail($user)->actionUrl)->toContain('/admin/reset-password/');

        return true;
    });
});

it('gives the same response for unknown emails', function () {
    $this->post('/admin/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');
});

it('resets the password with a valid token', function () {
    $user = editor();
    $token = Password::createToken($user);

    $this->post('/admin/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertRedirect('/admin/login');

    expect(Hash::check('NewPassword123', $user->fresh()->password))->toBeTrue();
});

it('signs the account out of every browser and the app when the password is reset', function () {
    config(['session.driver' => 'database']);
    $user = teacher();
    $user->createToken('mobile', ['portal']);
    DB::table('sessions')->insert(['id' => str_repeat('b', 40), 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->post('/admin/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertRedirect('/admin/login');

    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    expect($user->tokens()->count())->toBe(0);
});

it('rejects a weak new password', function () {
    $user = editor();

    $this->post('/admin/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');
});
