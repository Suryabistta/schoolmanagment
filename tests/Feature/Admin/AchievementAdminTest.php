<?php

use App\Enums\AchievementCategory;
use App\Models\Achievement;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;

beforeEach(fn () => $this->actingAs(editor()));

it('creates a highlighted SEE achievement shown on the website and homepage', function () {
    $this->post('/admin/achievements', [
        'title' => '100% pass rate in SEE 2082', 'category' => 'see', 'achieved_on' => '2025-07-01',
        'description' => 'All passed.', 'is_highlighted' => 1, 'status' => 'published',
    ])->assertSessionHasNoErrors();

    $a = Achievement::firstWhere('title', '100% pass rate in SEE 2082');
    expect($a->category)->toBe(AchievementCategory::See)->and($a->is_highlighted)->toBeTrue();
    $this->get('/achievements')->assertSee('100% pass rate in SEE 2082');
    $this->get('/')->assertSee('100% pass rate in SEE 2082');
});

it('validates input', function () {
    $this->post('/admin/achievements', [
        'title' => '', 'category' => 'lottery', 'achieved_on' => now()->addYear()->toDateString(), 'status' => 'published',
        'image' => UploadedFile::fake()->create('cert.docx', 5),
    ])->assertSessionHasErrors(['title', 'category', 'achieved_on', 'image']);
});

it('filters by category and toggles status', function () {
    $s = Achievement::create(['title' => 'Football cup', 'category' => AchievementCategory::Sports, 'status' => 'draft']);
    Achievement::create(['title' => 'Dance award', 'category' => AchievementCategory::Cultural, 'status' => 'draft']);

    $this->get('/admin/achievements?category=sports')->assertSee('Football cup')->assertDontSee('Dance award');

    $this->patch("/admin/achievements/{$s->id}/status", ['status' => 'published']);
    $this->get('/achievements')->assertSee('Football cup')->assertDontSee('Dance award');
});

it('reorders, updates and deletes', function () {
    $a = Achievement::create(['title' => 'A', 'category' => 'academic', 'sort_order' => 0]);
    $b = Achievement::create(['title' => 'B', 'category' => 'academic', 'sort_order' => 1]);

    $this->patch("/admin/achievements/{$b->id}/move", ['direction' => 'up']);
    expect(Achievement::orderBy('sort_order')->pluck('title')->all())->toBe(['B', 'A']);

    $this->put("/admin/achievements/{$a->id}", ['title' => 'A2', 'category' => 'award', 'status' => 'draft'])->assertSessionHasNoErrors();
    expect($a->fresh()->title)->toBe('A2');

    $this->delete("/admin/achievements/{$a->id}")->assertRedirect('/admin/achievements');
    expect(Achievement::withTrashed()->find($a->id)->trashed())->toBeTrue();
});

it('cannot touch another school\'s achievement', function () {
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => Achievement::create(['title' => 'Theirs', 'category' => 'sports']));
    app(CurrentSchool::class)->set($this->school);

    $this->get("/admin/achievements/{$theirs->id}/edit")->assertNotFound();
    $this->put("/admin/achievements/{$theirs->id}", ['title' => 'X', 'category' => 'sports', 'status' => 'draft'])->assertNotFound();
    $this->delete("/admin/achievements/{$theirs->id}")->assertNotFound();
});

it('is unavailable when the achievements module is off', function () {
    app(ModuleManager::class)->override($this->school, 'achievements', false);
    $this->get('/admin/achievements')->assertNotFound();
});

it('renders the list, create and edit pages', function () {
    $a = Achievement::create(['title' => 'Cup', 'category' => 'sports', 'achieved_on' => '2024-04-13']);
    $this->get('/admin/achievements')->assertOk()->assertSee('1 Baisakh 2081');
    $this->get('/admin/achievements/create')->assertOk()->assertSee('SEE results');
    $this->get("/admin/achievements/{$a->id}/edit")->assertOk();
});
