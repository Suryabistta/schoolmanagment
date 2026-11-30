<?php

use App\Models\User;

it('switches the admin panel language from the top bar and returns to the page', function () {
    $admin = schoolAdmin();

    $this->actingAs($admin)->from(route('admin.students.index'))
        ->put(route('admin.locale.update'), ['locale' => 'ne'])
        ->assertRedirect(route('admin.students.index'));

    expect($admin->fresh()->locale)->toBe('ne');
    $this->get(route('admin.dashboard'))->assertSee('<html lang="ne">', false);
});

it('offers the language switch in the admin top bar, with the current language marked', function () {
    $this->actingAs(schoolAdmin(['locale' => 'ne']))->get(route('admin.dashboard'))->assertOk()
        ->assertSee('action="'.route('admin.locale.update').'"', false)
        ->assertSee('name="locale" value="ne" lang="ne" aria-pressed="true"', false)
        ->assertSee('name="locale" value="en" lang="en" aria-pressed="false"', false);
});

it('accepts only English and Nepali', function (mixed $locale) {
    $admin = schoolAdmin(['locale' => 'ne']);

    $this->actingAs($admin)->put(route('admin.locale.update'), ['locale' => $locale])->assertSessionHasErrors('locale');
    expect($admin->fresh()->locale)->toBe('ne');
})->with(['fr', '', null]);

it('switches the console language for a platform user, also before two-factor is set up', function () {
    $this->actAsConsole();
    $owner = User::factory()->create(['role' => 'platform_owner', 'school_id' => null]);

    $this->actingAs($owner)->from('http://admin.localhost/two-factor')
        ->put(route('console.locale.update'), ['locale' => 'ne'])
        ->assertRedirect('http://admin.localhost/two-factor');

    expect($owner->fresh()->locale)->toBe('ne');
});

it('sends guests to sign in instead of changing a language', function () {
    $this->put(route('admin.locale.update'), ['locale' => 'ne'])->assertRedirect(route('admin.login'));
});

it('hides the switch during a read-only support session and refuses the change', function () {
    $admin = schoolAdmin(['locale' => 'en']);
    $this->actingAs($admin)->withSession(['support_session' => ['user_id' => 999, 'by' => 'Support (support@example.com)', 'started_at' => now()->getTimestamp()]]);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Support session')
        ->assertDontSee('action="'.route('admin.locale.update').'"', false);
    $this->put(route('admin.locale.update'), ['locale' => 'ne'])->assertSessionHas('error');
    expect($admin->fresh()->locale)->toBe('en');
});
