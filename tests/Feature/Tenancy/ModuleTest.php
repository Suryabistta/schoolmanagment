<?php

use App\Models\NewsArticle;
use App\Models\Plan;
use App\Models\Testimonial;
use App\Services\ModuleManager;

function setModule(string $key, ?bool $on): void
{
    app(ModuleManager::class)->override(test()->school, $key, $on);
}

it('hides a disabled module\'s pages, menu links and homepage section', function () {
    NewsArticle::create(['title' => 'Visible news', 'status' => 'published', 'published_at' => now()->subDay()]);
    $this->get('/')->assertSee('Visible news');

    setModule('news', false);

    $this->get('/news')->assertNotFound();
    $this->get('/news/visible-news')->assertNotFound();
    $this->get('/')->assertOk()->assertDontSee('Visible news')->assertDontSee('href="http://test.localhost/news"', false);
});

it('keeps data when a module is turned off and back on', function () {
    NewsArticle::create(['title' => 'Kept article', 'status' => 'published', 'published_at' => now()->subDay()]);

    setModule('news', false);
    setModule('news', null);

    $this->get('/news')->assertOk()->assertSee('Kept article');
});

it('follows the plan unless overridden', function () {
    $basic = Plan::create(['key' => 'basic-test', 'name' => 'Basic', 'modules' => ['news']]);
    $this->school->update(['plan_id' => $basic->id]);
    $this->school->refresh();
    app(ModuleManager::class)->flush($this->school);

    $this->get('/news')->assertOk();
    $this->get('/gallery')->assertNotFound();

    setModule('gallery', true);
    $this->get('/gallery')->assertOk();
});

it('keeps core modules on and planned modules off', function () {
    config(['modules.planned' => ['name' => 'Planned', 'group' => 'Test', 'available' => false]]);
    $modules = app(ModuleManager::class);
    setModule('planned', true);

    expect($modules->enabled('website'))->toBeTrue()
        ->and($modules->enabled('planned'))->toBeFalse()
        ->and(fn () => $modules->override($this->school, 'website', false))->toThrow(InvalidArgumentException::class);
});

it('drops modules whose dependencies are off', function () {
    config(['modules.alpha' => ['name' => 'Alpha', 'group' => 'Test'], 'modules.beta' => ['name' => 'Beta', 'group' => 'Test', 'depends' => ['alpha']]]);
    setModule('alpha', true);
    setModule('beta', true);
    expect(module_enabled('beta'))->toBeTrue();

    setModule('alpha', false);
    expect(module_enabled('beta'))->toBeFalse();
});

it('hides homepage testimonials when the module is off', function () {
    Testimonial::create(['name' => 'Happy Parent', 'body' => 'Great.', 'status' => 'published']);
    setModule('testimonials', false);

    $this->get('/')->assertDontSee('Happy Parent');
});

it('replaces Apply now when admissions is off', function () {
    setModule('admissions', false);

    $this->get('/')->assertDontSee('Apply now')->assertSee('Contact us');
    $this->get('/admissions')->assertNotFound();
});
