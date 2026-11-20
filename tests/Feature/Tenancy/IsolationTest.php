<?php

use App\Enums\Role;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\Page;
use App\Models\User;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use App\Tenancy\TenantNotResolvedException;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Create content as another school, then switch back to the test school. */
function asOtherSchool(callable $callback): mixed
{
    $other = test()->makeSchool('other');

    return app(CurrentSchool::class)->run($other, fn () => $callback($other));
}

it('never shows another school\'s content, by listing or by slug', function (string $model, array $attrs, string $listUrl, string $showUrl) {
    asOtherSchool(fn () => $model::create([...$attrs, 'status' => 'published']));

    $first = collect($attrs)->first(fn ($v) => is_string($v) && ! str_contains($v, '-'));
    $this->get($listUrl)->assertOk()->assertDontSee($first);
    $this->get($showUrl)->assertNotFound();
})->with([
    'news' => [NewsArticle::class, ['title' => 'Other school secret', 'published_at' => now()->subDay()], '/news', '/news/other-school-secret'],
    'notices' => [Notice::class, ['title' => 'Other school notice', 'published_at' => now()->subDay()], '/notices', '/notices/other-school-notice'],
    'events' => [Event::class, ['title' => 'Other school event', 'starts_at' => now()->addDay()], '/events', '/events/other-school-event'],
    'albums' => [GalleryAlbum::class, ['title' => 'Other school album'], '/gallery', '/gallery/other-school-album'],
]);

it('lets two schools use the same slug independently', function () {
    NewsArticle::create(['title' => 'Annual day', 'content' => '<p>Ours</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
    asOtherSchool(fn () => NewsArticle::create(['title' => 'Annual day', 'content' => '<p>Theirs</p>', 'status' => 'published', 'published_at' => now()->subDay()]));

    $this->get('/news/annual-day')->assertOk()->assertSee('Ours')->assertDontSee('Theirs');
    expect(NewsArticle::count())->toBe(1);
});

it('keeps settings separate per school', function () {
    app(SettingsService::class)->set(['phone' => '01-1111111']);
    asOtherSchool(fn () => app(SettingsService::class)->set(['phone' => '01-2222222']));

    $this->get('/')->assertSee('01-1111111')->assertDontSee('01-2222222');
});

it('does not let a school admin sign in to another school', function () {
    asOtherSchool(fn () => User::factory()->create(['email' => 'other-admin@example.com', 'role' => Role::SchoolAdmin]));

    $this->post('/admin/login', ['email' => 'other-admin@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('rejects a session belonging to another school', function () {
    $otherAdmin = asOtherSchool(fn () => User::factory()->create(['role' => Role::SchoolAdmin]));

    // The session holds a user id that does not exist in this school's user scope.
    $this->withSession(['login_web_'.sha1(SessionGuard::class) => $otherAdmin->id])
        ->get('/admin')->assertRedirect('/admin/login');
});

it('does not let a platform owner sign in to a school admin', function () {
    platformOwner(['email' => 'owner@example.com']);

    $this->post('/admin/login', ['email' => 'owner@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
});

it('stores uploads in the school\'s own folder', function () {
    Storage::fake('public');

    $this->actingAs(schoolAdmin())->put('/admin/settings', [
        'school_name' => 'Test', 'date_display' => 'both',
        'color_primary' => '#15365B', 'color_secondary' => '#2563EB', 'color_accent' => '#D6A84F',
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);

    expect(Storage::disk('public')->allFiles())->each->toStartWith("schools/{$this->school->id}/");
});

it('refuses to query school data when no school is set', function () {
    app(CurrentSchool::class)->set(null);

    expect(fn () => Page::count())->toThrow(TenantNotResolvedException::class)
        ->and(fn () => NewsArticle::create(['title' => 'Orphan']))->toThrow(TenantNotResolvedException::class);
});

it('does not leak data across schools through cache', function () {
    $this->get('/')->assertOk(); // warm this school's caches
    $other = test()->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => app(SettingsService::class)->set(['school_name' => 'Other Academy']));

    $this->get('/')->assertDontSee('Other Academy');
    $this->get('http://other.localhost/')->assertSee('Other Academy');
});
