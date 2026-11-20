<?php

use App\Models\SocialLink;

it('renders every main navigation page', function (string $route) {
    $this->get(route($route))->assertOk()->assertSee('Apply now');
})->with(array_column((require __DIR__.'/../../../config/navigation.php')['main'], 'route'));

it('marks the current page in the navigation', function () {
    $this->get(route('about'))->assertSee('aria-current="page"', false);
});

it('returns a branded 404 for unknown pages', function () {
    $this->get('/no-such-page')->assertNotFound()->assertSee("We couldn't find that page", false);
});

it('sends security headers', function () {
    $this->get('/')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('does not expose the admin panel to search engines', function () {
    $this->get('/admin/login')->assertSee('noindex, nofollow', false);
});

it('renders from a warm serialized cache', function () {
    // The array store used in tests does not serialize; the production database/file store does.
    config(['cache.default' => 'file']);
    Cache::flush();
    SocialLink::create(['platform' => 'facebook', 'url' => 'https://facebook.com/school']);

    $this->get('/')->assertOk();
    $this->get('/')->assertOk()->assertSee('https://facebook.com/school');

    Cache::flush();
});
