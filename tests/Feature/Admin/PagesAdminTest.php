<?php

use App\Enums\PageType;
use App\Models\Page;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

function pagePayload(array $overrides = []): array
{
    return ['type' => 'about', 'title' => 'Our history', 'status' => 'published', 'content' => '<p>Founded in 2057 BS.</p>', ...$overrides];
}

it('lists pages grouped by section, with search and filters', function () {
    Page::create(['type' => PageType::Academic, 'title' => 'Curriculum', 'status' => 'published']);

    $this->get('/admin/pages')->assertOk()->assertSee('Curriculum')->assertSee("Principal's message")->assertSee('Built-in');
    $this->get('/admin/pages?q=curri')->assertSee('Curriculum')->assertDontSee('Privacy policy');
    $this->get('/admin/pages?type=general')->assertSee('Privacy policy')->assertDontSee('Curriculum');
    $this->get('/admin/pages?status=published')->assertSee('Curriculum')->assertDontSee('Privacy policy');
});

it('creates a page that appears on the public site', function () {
    Storage::fake('public');

    $this->post('/admin/pages', pagePayload(['image' => UploadedFile::fake()->image('old.jpg')]))->assertRedirect()->assertSessionHasNoErrors();

    $page = Page::firstWhere('slug', 'our-history');
    expect($page->image)->toStartWith("schools/{$this->school->id}/pages/");
    $this->get('/about/our-history')->assertOk()->assertSee('Founded in 2057 BS.');
    $this->get('/about')->assertSee('Our history');
});

it('validates pages', function () {
    Page::create(['type' => PageType::About, 'title' => 'Taken', 'slug' => 'taken']);

    $this->post('/admin/pages', ['type' => 'secret', 'title' => '', 'status' => 'live', 'slug' => 'Not Valid', 'image' => UploadedFile::fake()->create('x.svg', 2, 'image/svg+xml')])
        ->assertSessionHasErrors(['type', 'title', 'status', 'slug', 'image']);
    $this->post('/admin/pages', pagePayload(['slug' => 'taken']))->assertSessionHasErrors('slug');
});

it('updates a page and keeps its address when the slug field is cleared', function () {
    $page = Page::create(['type' => PageType::About, 'title' => 'History', 'slug' => 'history', 'status' => 'draft']);

    $this->put('/admin/pages/history', pagePayload(['title' => 'Our long history', 'slug' => '']))->assertSessionHasNoErrors();

    expect($page->fresh()->title)->toBe('Our long history')->and($page->fresh()->slug)->toBe('history');
});

it('publishes and unpublishes a page', function () {
    $page = Page::create(['type' => PageType::About, 'title' => 'Values', 'status' => 'draft']);

    $this->patch("/admin/pages/{$page->slug}/status", ['status' => 'published']);
    $this->get('/about/values')->assertOk();

    $this->patch("/admin/pages/{$page->slug}/status", ['status' => 'draft']);
    $this->get('/about/values')->assertNotFound();
});

it('reorders pages within their section', function () {
    $a = Page::create(['type' => PageType::Policy, 'title' => 'A policy', 'sort_order' => 0]);
    $b = Page::create(['type' => PageType::Policy, 'title' => 'B policy', 'sort_order' => 1]);

    $this->patch("/admin/pages/{$b->slug}/move", ['direction' => 'up'])->assertRedirect();

    expect(Page::where('type', 'policy')->orderBy('sort_order')->pluck('title')->all())->toBe(['B policy', 'A policy']);
    $this->patch("/admin/pages/{$b->slug}/move", ['direction' => 'sideways'])->assertSessionHasErrors('direction');
});

it('protects built-in pages from deletion and from changing address or section', function () {
    $intro = Page::firstWhere('slug', Page::INTRODUCTION);

    $this->delete('/admin/pages/introduction')->assertForbidden();
    expect(Page::where('slug', Page::INTRODUCTION)->exists())->toBeTrue();

    $this->put('/admin/pages/introduction', pagePayload(['title' => 'About our school', 'type' => 'general', 'slug' => 'hijacked']))->assertSessionHasNoErrors();

    $intro->refresh();
    expect($intro->title)->toBe('About our school')->and($intro->slug)->toBe('introduction')->and($intro->type)->toBe(PageType::About);
});

it('saves the principal details on the principal message page only', function () {
    $this->put('/admin/pages/principal-message', pagePayload([
        'title' => "Principal's message", 'excerpt' => 'Every child matters.',
        'data' => ['name' => 'Sita Sharma', 'designation' => 'Principal', 'qualification' => 'M.Ed.'],
    ]))->assertSessionHasNoErrors();

    expect(Page::firstWhere('slug', Page::PRINCIPAL_MESSAGE)->datum('name'))->toBe('Sita Sharma');
    $this->get('/')->assertSee('Every child matters.')->assertSee('Sita Sharma');

    $this->post('/admin/pages', pagePayload(['title' => 'Other', 'data' => ['name' => 'Ignored']]));
    expect(Page::firstWhere('slug', 'other')->data)->toBeNull();
});

it('deletes an ordinary page', function () {
    $page = Page::create(['type' => PageType::About, 'title' => 'Old page']);

    $this->delete("/admin/pages/{$page->slug}")->assertRedirect('/admin/pages');
    expect(Page::find($page->id))->toBeNull();
});

it('cannot reach another school\'s page', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => Page::create(['type' => PageType::About, 'title' => 'Their page', 'slug' => 'their-page']));
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/pages/their-page/edit')->assertNotFound();
    $this->put('/admin/pages/their-page', pagePayload())->assertNotFound();
    $this->delete('/admin/pages/their-page')->assertNotFound();
    $this->get('/admin/pages')->assertDontSee('Their page');
});

it('requires sign-in', function () {
    auth()->logout();
    $this->get('/admin/pages')->assertRedirect('/admin/login');
});
