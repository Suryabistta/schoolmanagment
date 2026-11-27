<?php

use App\Enums\Role;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->actAsConsole();
});

/** The setup key printed under the QR code, as someone without a camera would type it. */
function setupKeyOn(TestResponse $page): string
{
    preg_match('/setup key" in the app and type <code[^>]*>([A-Z2-7 ]+)<\/code>/', $page->getContent(), $match);

    return str_replace(' ', '', $match[1] ?? '');
}

it('sends a platform user without two-factor to set it up before any console page', function (string $uri) {
    $owner = User::factory()->create(['role' => Role::PlatformOwner, 'school_id' => null]);

    $this->actingAs($owner)->get($uri)->assertRedirect('http://admin.localhost/two-factor');
})->with(['/', '/schools', '/announcements']);

it('refuses the console\'s support link to a platform user without two-factor', function () {
    $owner = User::factory()->create(['role' => Role::PlatformOwner, 'school_id' => null]);

    $this->actingAs($owner)->post("/schools/{$this->school->id}/support")->assertRedirect('http://admin.localhost/two-factor');
});

it('lets an owner made with platform:create-owner sign in, set up two-factor and then use the console', function () {
    $this->artisan('platform:create-owner')
        ->expectsQuestion('Full name', 'Platform Owner')
        ->expectsQuestion('Email address', 'owner@example.com')
        ->expectsQuestion('Password (min 10 chars, upper & lower case, a number)', 'StrongPass123')
        ->assertSuccessful();

    $this->post('/login', ['email' => 'owner@example.com', 'password' => 'StrongPass123'])->assertRedirect('http://admin.localhost');
    $this->get('/')->assertRedirect('http://admin.localhost/two-factor');
    $setup = $this->get('/two-factor')->assertOk()->assertSee('<svg', false);
    $this->post('/two-factor', ['code' => Totp::code(setupKeyOn($setup), Totp::timeStep())])
        ->assertOk()
        ->assertSee('they will not be shown again');

    expect(User::firstWhere('email', 'owner@example.com')->hasTwoFactorEnabled())->toBeTrue();
    $this->get('/')->assertOk()->assertSee('Overview');
});

it('shows the recovery codes once, when two-factor is turned on', function () {
    $owner = User::factory()->create(['role' => Role::PlatformOwner, 'school_id' => null]);
    $this->actingAs($owner);
    $secret = setupKeyOn($this->get('/two-factor'));

    $confirmed = $this->post('/two-factor', ['code' => Totp::code($secret, Totp::timeStep())])->assertOk();

    preg_match_all('/<li>([a-z0-9]{5}-[a-z0-9]{5})<\/li>/', $confirmed->getContent(), $codes);
    expect($codes[1])->toHaveCount(8);
    $this->get('/two-factor')->assertOk()->assertSee('8 of 8 recovery codes left')->assertDontSee($codes[1][0]);
});

it('does not turn two-factor on with a wrong code', function () {
    $owner = User::factory()->create(['role' => Role::PlatformOwner, 'school_id' => null]);
    $this->actingAs($owner)->get('/two-factor');

    $this->post('/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');

    expect($owner->fresh()->hasTwoFactorEnabled())->toBeFalse();
    $this->get('/')->assertRedirect('http://admin.localhost/two-factor');
});
