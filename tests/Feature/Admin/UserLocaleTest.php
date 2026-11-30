<?php

it('shows the admin panel in English to someone who has not chosen a language', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('My account')
        ->assertDontSee('मेरो खाता');
});

it('shows the admin panel in Nepali to someone who chose Nepali', function () {
    $this->actingAs(schoolAdmin(['locale' => 'ne']));

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<html lang="ne">', false)
        ->assertSee('मेरो खाता')
        ->assertSee('ड्यासबोर्ड');
});

it('keeps one person\'s language out of the next person\'s pages', function () {
    $this->actingAs(schoolAdmin(['locale' => 'ne']))->get(route('admin.dashboard'))->assertSee('<html lang="ne">', false);

    $this->actingAs(schoolAdmin())->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertDontSee('मेरो खाता');
});

it('leaves the public website in its own language for a signed-in person who chose Nepali', function () {
    $this->actingAs(schoolAdmin(['locale' => 'ne']));

    $this->get('/')->assertOk()->assertSee('<html lang="en">', false)->assertSee('About Us');
});

it('shows the platform console in the platform user\'s language', function () {
    $this->actAsConsole();
    $this->actingAs(platformOwner(['locale' => 'ne']));

    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="ne">', false)
        ->assertSee('साइन आउट');
});

it('saves the language chosen on My account', function () {
    $admin = schoolAdmin(['name' => 'Asha Rai', 'email' => 'asha@example.com']);
    $this->actingAs($admin);

    $response = $this->put(route('admin.profile.update'), ['name' => 'Asha Rai', 'email' => 'asha@example.com', 'locale' => 'ne']);

    $response->assertRedirect()->assertSessionHasNoErrors();
    expect($admin->fresh()->locale)->toBe('ne');
    $this->get(route('admin.profile.edit'))->assertOk()->assertSee('<html lang="ne">', false)->assertSee('मेरो खाता');
});

it('rejects a language the admin panel does not offer', function () {
    $admin = schoolAdmin(['name' => 'Asha Rai', 'email' => 'asha@example.com', 'locale' => 'ne']);
    $this->actingAs($admin);

    $response = $this->put(route('admin.profile.update'), ['name' => 'Asha Rai', 'email' => 'asha@example.com', 'locale' => 'fr']);

    $response->assertSessionHasErrors('locale');
    expect($admin->fresh()->locale)->toBe('ne');
});

it('falls back to English when the stored language is not one the panel offers', function () {
    $admin = schoolAdmin();
    $admin->forceFill(['locale' => 'xx'])->save();
    $this->actingAs($admin);

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('<html lang="en">', false);
});
