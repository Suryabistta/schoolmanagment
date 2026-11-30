<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Totp;
use Database\Factories\UserFactory;

function currentCode(int $stepOffset = 0): string
{
    return Totp::code(UserFactory::TWO_FACTOR_SECRET, Totp::timeStep() + $stepOffset);
}

/** A school editor with two-factor on, who has just typed the right password. */
function passwordAccepted(): User
{
    $user = User::factory()->withTwoFactor()->create(['role' => Role::Editor, 'email' => 'staff@example.com']);
    test()->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');

    return $user;
}

it('asks for an authenticator code after the password, then signs in on a new session', function () {
    $user = passwordAccepted();
    $this->assertGuest();
    $this->get('/admin/two-factor-challenge')->assertOk()->assertSee('Enter your code');
    $sessionBefore = session()->getId();

    $this->post('/admin/two-factor-challenge', ['code' => currentCode()])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionBefore)
        ->and(AuditLog::where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('accepts the code from the previous 30 seconds', function () {
    $user = passwordAccepted();

    $this->post('/admin/two-factor-challenge', ['code' => currentCode(-1)])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

it('does not sign in with a wrong code', function () {
    passwordAccepted();

    $this->post('/admin/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('does not accept the same code twice', function () {
    $this->freezeTime();
    passwordAccepted();
    $this->post('/admin/two-factor-challenge', ['code' => currentCode()])->assertRedirect('/admin');
    $this->post('/admin/logout');

    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password']);
    $this->post('/admin/two-factor-challenge', ['code' => currentCode()])->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('signs in with a recovery code, once', function () {
    $user = passwordAccepted();
    $codes = app(TwoFactorService::class)->enable($user, UserFactory::TWO_FACTOR_SECRET, Totp::timeStep() - 5);

    $this->post('/admin/two-factor-challenge', ['code' => strtoupper($codes[0])])->assertRedirect('/admin');
    $this->post('/admin/logout');
    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password']);
    $this->post('/admin/two-factor-challenge', ['code' => $codes[0]])->assertSessionHasErrors('code');

    $this->assertGuest();
    expect(app(TwoFactorService::class)->recoveryCodesLeft($user->fresh()))->toBe(7);
});

it('pauses code attempts after five wrong codes, even with a fresh password step', function () {
    $this->freezeTime();
    passwordAccepted();
    foreach (range(1, 5) as $_) {
        $this->post('/admin/two-factor-challenge', ['code' => '000000']);
    }
    $this->post('/admin/login', ['email' => 'staff@example.com', 'password' => 'password']);

    $this->post('/admin/two-factor-challenge', ['code' => currentCode()])->assertSessionHasErrors(['code' => __('auth.throttle', ['seconds' => 900, 'minutes' => 15])]);

    $this->assertGuest();
});

it('sends the person back to their password when the code comes after five minutes', function () {
    passwordAccepted();
    $this->travel(6)->minutes();

    $this->post('/admin/two-factor-challenge', ['code' => currentCode()])->assertRedirect('/admin/login')->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('shows the code form only after a correct password', function () {
    $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');
});

it('lets school staff sign in without two-factor, which is optional for them', function () {
    $user = editor(['email' => 'plain@example.com']);

    $this->post('/admin/login', ['email' => 'plain@example.com', 'password' => 'password'])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

it('lets school staff turn two-factor on from My account', function () {
    $user = editor();
    $this->actingAs($user)->get('/admin/profile')->assertOk()->assertSee('Set up two-factor sign-in');
    $page = $this->get('/admin/profile/two-factor')->assertOk();
    preg_match('/setup key" in the app and type <code[^>]*>([A-Z2-7 ]+)<\/code>/', $page->getContent(), $key);

    $this->post('/admin/profile/two-factor', ['code' => Totp::code(str_replace(' ', '', $key[1]), Totp::timeStep())])
        ->assertOk()->assertSee('Save your recovery codes');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue()
        ->and(AuditLog::where('action', 'two_factor.enabled')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('turns two-factor off only with the current password and a code', function () {
    $user = User::factory()->withTwoFactor()->create(['role' => Role::Editor]);
    $this->actingAs($user);

    $this->delete('/admin/profile/two-factor', ['current_password' => 'wrong', 'code' => currentCode()])->assertSessionHasErrors('current_password');
    $this->delete('/admin/profile/two-factor', ['current_password' => 'password', 'code' => '000000'])->assertSessionHasErrors('code');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();

    $this->delete('/admin/profile/two-factor', ['current_password' => 'password', 'code' => currentCode()])->assertRedirect('/admin/profile/two-factor');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});
