<?php

use App\Events\ContentPublished;
use App\Models\AuditLog;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

it('lists, searches and filters articles', function () {
    NewsArticle::create(['title' => 'Science fair', 'status' => 'published', 'published_at' => now()->subDay()]);
    NewsArticle::create(['title' => 'Draft about sports', 'status' => 'draft']);

    $this->get('/admin/news')->assertOk()->assertSee('Science fair')->assertSee('Draft about sports');
    $this->get('/admin/news?q=science')->assertSee('Science fair')->assertDontSee('Draft about sports');
    $this->get('/admin/news?status=draft')->assertSee('Draft about sports')->assertDontSee('Science fair');
    $this->get('/admin/news?sort=title&dir=asc')->assertSeeInOrder(['Draft about sports', 'Science fair']);
    $this->get('/admin/news?sort=password')->assertOk(); // unknown sort column ignored
});

it('creates a published article with an image and fires ContentPublished', function () {
    Storage::fake('public');
    Event::fake([ContentPublished::class]);
    $category = NewsCategory::create(['name' => 'Sports']);

    $this->post('/admin/news', [
        'title' => 'Football champions',
        'excerpt' => 'We won.',
        'content' => '<p>Great match</p><script>alert(1)</script>',
        'category_id' => $category->id,
        'status' => 'published',
        'featured_image' => UploadedFile::fake()->image('match.jpg', 1600, 900),
    ])->assertRedirect()->assertSessionHas('success', 'Article published.');

    $article = NewsArticle::firstWhere('slug', 'football-champions');
    expect($article->published_at)->not->toBeNull()
        ->and($article->content)->not->toContain('<script')
        ->and($article->author_id)->toBe(auth()->id())
        ->and(AuditLog::where('action', 'news_article.created')->exists())->toBeTrue();
    Storage::disk('public')->assertExists($article->featured_image);
    Event::assertDispatched(ContentPublished::class, fn ($e) => $e->content->is($article));

    $this->get('/news/football-champions')->assertOk();
});

it('schedules an article for later without firing ContentPublished', function () {
    Event::fake([ContentPublished::class]);

    $this->post('/admin/news', ['title' => 'Future', 'status' => 'published', 'published_at' => now()->addDays(3)->format('Y-m-d\TH:i')])
        ->assertSessionHas('success', fn ($m) => str_starts_with($m, 'Article scheduled'));

    Event::assertNotDispatched(ContentPublished::class);
    $this->get('/news/future')->assertNotFound();
});

it('validates input', function () {
    $other = $this->makeSchool('other');
    $foreignCategory = app(CurrentSchool::class)->run($other, fn () => NewsCategory::create(['name' => 'Theirs']));
    app(CurrentSchool::class)->set($this->school);
    NewsArticle::create(['title' => 'Taken', 'slug' => 'taken']);

    $this->post('/admin/news', [
        'title' => '',
        'slug' => 'Bad Slug!',
        'status' => 'live',
        'category_id' => $foreignCategory->id,
        'featured_image' => UploadedFile::fake()->create('evil.php', 5, 'application/x-php'),
    ])->assertSessionHasErrors(['title', 'slug', 'status', 'category_id', 'featured_image']);

    $this->post('/admin/news', ['title' => 'X', 'slug' => 'taken', 'status' => 'draft'])->assertSessionHasErrors('slug');
});

it('rejects a featured image with more pixels than can be decoded, however small the file', function () {
    Storage::fake('public');

    $this->post('/admin/news', ['title' => 'Sports week', 'status' => 'draft', 'featured_image' => pngDeclaring(8000, 8000)])
        ->assertSessionHasErrors(['featured_image' => 'The featured image is too large to process. Use an image of at most 16 megapixels (for example 4000 × 4000 pixels), with no side longer than 8000 pixels.']);

    expect(NewsArticle::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('updates an article and replaces its image', function () {
    Storage::fake('public');
    $this->post('/admin/news', ['title' => 'Original', 'status' => 'draft', 'featured_image' => UploadedFile::fake()->image('a.jpg')]);
    $article = NewsArticle::firstWhere('title', 'Original');
    $oldImage = $article->featured_image;

    $this->put("/admin/news/{$article->slug}", ['title' => 'Renamed', 'slug' => $article->slug, 'status' => 'draft', 'featured_image' => UploadedFile::fake()->image('b.jpg')])
        ->assertSessionHasNoErrors();

    $article->refresh();
    expect($article->title)->toBe('Renamed')->and($article->featured_image)->not->toBe($oldImage);
    Storage::disk('public')->assertMissing($oldImage);

    $this->put("/admin/news/{$article->slug}", ['title' => 'Renamed', 'status' => 'draft', 'remove_featured_image' => 1]);
    expect($article->fresh()->featured_image)->toBeNull();
});

it('publishes and unpublishes from the list', function () {
    $article = NewsArticle::create(['title' => 'Quick', 'status' => 'draft']);

    $this->patch("/admin/news/{$article->slug}/status", ['status' => 'published'])->assertSessionHas('success');
    expect($article->fresh()->isPublished())->toBeTrue();

    $this->patch("/admin/news/{$article->slug}/status", ['status' => 'draft']);
    expect($article->fresh()->isPublished())->toBeFalse();
});

it('previews a draft for staff only', function () {
    $article = NewsArticle::create(['title' => 'Secret draft', 'content' => '<p>Body</p>', 'status' => 'draft']);

    $this->get("/admin/news/{$article->slug}/preview")->assertOk()->assertSee('Visitors cannot see this page yet');
    auth()->logout();
    $this->get("/admin/news/{$article->slug}/preview")->assertRedirect('/admin/login');
    $this->get('/news/secret-draft')->assertNotFound();
});

it('soft-deletes an article', function () {
    $article = NewsArticle::create(['title' => 'Gone', 'status' => 'published', 'published_at' => now()]);

    $this->delete("/admin/news/{$article->slug}")->assertRedirect('/admin/news');
    expect(NewsArticle::withTrashed()->find($article->id)->trashed())->toBeTrue();
});

it('cannot touch another school\'s article', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => NewsArticle::create(['title' => 'Theirs', 'slug' => 'theirs']));
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/news/theirs/edit')->assertNotFound();
    $this->put('/admin/news/theirs', ['title' => 'Hacked', 'status' => 'draft'])->assertNotFound();
    $this->delete('/admin/news/theirs')->assertNotFound();
});

it('manages categories', function () {
    $this->post('/admin/news-categories', ['name' => 'Sports'])->assertSessionHas('success');
    $this->post('/admin/news-categories', ['name' => 'Sports'])->assertSessionHasErrors('name');
    $category = NewsCategory::firstWhere('name', 'Sports');
    $article = NewsArticle::create(['title' => 'A', 'category_id' => $category->id]);

    $this->put("/admin/news-categories/{$category->slug}", ['name' => 'Athletics'])->assertSessionHas('success');
    $this->delete("/admin/news-categories/{$category->slug}");

    expect(NewsCategory::count())->toBe(0)->and($article->fresh()->category_id)->toBeNull();
});

it('is unavailable when the news module is off', function () {
    app(ModuleManager::class)->override($this->school, 'news', false);

    $this->get('/admin/news')->assertNotFound();
    $this->get('/admin')->assertOk()->assertDontSee('/admin/news"', false);
});

it('requires a signed-in staff member', function () {
    auth()->logout();
    $this->get('/admin/news')->assertRedirect('/admin/login');
    $this->post('/admin/news', ['title' => 'x', 'status' => 'draft'])->assertRedirect('/admin/login');
});
