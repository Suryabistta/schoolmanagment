<?php

use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\User;

beforeEach(function () {
    $this->makeSchool('everest', ['status' => SchoolStatus::Active]);
    $this->makeSchool('annapurna', ['status' => SchoolStatus::Suspended]);
    $this->makeSchool('kailash', ['status' => SchoolStatus::Suspended]);
    $this->actAsConsole();
});

it('puts every console section in the sidebar, in order, with sign out', function () {
    $this->actingAs(platformOwner())->get('/announcements')->assertOk()
        ->assertSee('id="app-sidebar"', false)
        ->assertSeeInOrder(['>Overview<', '>Schools<', '>Active<', '>Trial<', '>Suspended<', '>Closed<', '>Announcements<', '>Account security<', 'Sign out'], false)
        ->assertSee('action="http://admin.localhost/logout"', false)
        ->assertSee('href="#main"', false);
});

it('marks only the current section', function (string $uri, string $current) {
    $page = $this->actingAs(platformOwner())->get($uri)->assertOk();

    preg_match_all('/aria-current="page"[^>]*>.*?<span class="min-w-0 flex-1[^"]*">([^<]+)</s', $page->getContent(), $matches);
    expect($matches[1])->toBe([$current]);
})->with([
    'overview' => ['/', 'Overview'],
    'schools list' => ['/schools', 'Schools'],
    'a status filter' => ['/schools?status=suspended', 'Suspended'],
    'a school\'s page' => [fn () => '/schools/'.test()->school->id, 'Schools'],
    'add a school' => ['/schools/create', 'Schools'],
    'announcements' => ['/announcements', 'Announcements'],
    'account security' => ['/two-factor', 'Account security'],
]);

it('counts the schools in each status next to the quick filters', function () {
    $page = $this->actingAs(platformOwner())->get('/')->assertOk()->getContent();

    // The test school is active too: 4 schools, 2 active, 0 trial, 2 suspended, 0 closed.
    foreach (['Schools' => 4, 'Active' => 2, 'Trial' => 0, 'Suspended' => 2, 'Closed' => 0] as $label => $count) {
        expect($page)->toMatch('#>'.$label.'</span>\s*<span class="rounded-full bg-white/10[^"]*">'.$count.'</span>#');
    }
    expect($page)->toContain('href="http://admin.localhost/schools?status=suspended"');
});

it('lists the schools of the filter a status link opens', function () {
    $this->actingAs(platformOwner())->get('/schools?status=suspended')->assertOk()
        ->assertSee('Annapurna School')->assertSee('Kailash School')->assertDontSee('Everest School');
});

it('shows the overview with several schools and their addresses', function () {
    $this->actingAs(platformOwner())->get('/')->assertOk()
        ->assertSee('Recently added schools')->assertSee('everest.localhost')->assertSee('annapurna.localhost');
});

it('keeps the console menu while a platform user sets up two-factor, but not the pages behind it', function () {
    $owner = User::factory()->create(['role' => Role::PlatformOwner, 'school_id' => null]);

    $this->actingAs($owner)->get('/two-factor')->assertOk()->assertSee('id="app-sidebar"', false)->assertSee('>Account security<', false);
    $this->actingAs($owner)->get('/schools?status=active')->assertRedirect('http://admin.localhost/two-factor');
});

it('shows the console menu in the platform user\'s language', function () {
    $this->actingAs(platformOwner(['locale' => 'ne']))->get('/')->assertOk()
        ->assertSee('>सारांश<', false)->assertSee('>विद्यालयहरू<', false)->assertSee('>खाता सुरक्षा<', false)->assertSee('साइन आउट');
});
