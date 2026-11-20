<?php

use App\Models\Facility;
use App\Models\FacilityImage;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(editor());
});

it('creates a facility and shows it publicly', function () {
    $this->post('/admin/facilities', [
        'title' => 'Science laboratory', 'summary' => 'Labs.', 'status' => 'published',
        'image' => UploadedFile::fake()->image('lab.jpg'),
    ])->assertSessionHasNoErrors();

    $facility = Facility::firstWhere('slug', 'science-laboratory');
    expect($facility->image)->toStartWith("schools/{$this->school->id}/facilities/");
    $this->get('/facilities')->assertSee('Science laboratory');
});

it('validates input', function () {
    $this->post('/admin/facilities', ['title' => '', 'status' => 'x', 'image' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml')])
        ->assertSessionHasErrors(['title', 'status', 'image']);
});

it('uploads several photos at once, edits captions, reorders and deletes', function () {
    $facility = Facility::create(['title' => 'Library', 'status' => 'published']);

    $this->post("/admin/facilities/{$facility->slug}/images", [
        'images' => [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.png'), UploadedFile::fake()->image('3.webp')],
    ])->assertSessionHas('success', '3 photos added.');

    $images = $facility->images()->get();
    expect($images)->toHaveCount(3)->and($images->pluck('sort_order')->all())->toBe([0, 1, 2]);
    foreach ($images as $image) {
        Storage::disk('public')->assertExists($image->path);
    }

    [$first, $second] = [$images[0], $images[1]];
    $this->put("/admin/facilities/{$facility->slug}/images/{$first->id}", ['caption' => 'Reading room']);
    expect($first->fresh()->caption)->toBe('Reading room');

    $this->patch("/admin/facilities/{$facility->slug}/images/{$second->id}/move", ['direction' => 'up']);
    expect($facility->images()->pluck('id')->first())->toBe($second->id);

    $this->delete("/admin/facilities/{$facility->slug}/images/{$first->id}");
    expect(FacilityImage::find($first->id))->toBeNull();
    Storage::disk('public')->assertMissing($first->path);

    $this->get("/facilities/{$facility->slug}")->assertOk()->assertSee($second->url());
});

it('rejects bad photo uploads', function () {
    $facility = Facility::create(['title' => 'Library']);

    $this->post("/admin/facilities/{$facility->slug}/images", ['images' => []])->assertSessionHasErrors('images');
    $this->post("/admin/facilities/{$facility->slug}/images", ['images' => [UploadedFile::fake()->create('shell.php', 1, 'application/x-php')]])
        ->assertSessionHasErrors('images.0');
    $this->post("/admin/facilities/{$facility->slug}/images", ['images' => array_fill(0, 21, UploadedFile::fake()->image('x.jpg', 10, 10))])
        ->assertSessionHasErrors('images');

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('soft-deletes a facility and keeps its photo files', function () {
    $facility = Facility::create(['title' => 'Old hall', 'status' => 'published']);
    $this->post("/admin/facilities/{$facility->slug}/images", ['images' => [UploadedFile::fake()->image('x.jpg')]]);
    $path = $facility->images()->first()->path;

    $this->delete("/admin/facilities/{$facility->slug}")->assertRedirect('/admin/facilities');

    expect(Facility::withTrashed()->find($facility->id)->trashed())->toBeTrue();
    Storage::disk('public')->assertExists($path);
    $this->get('/facilities/old-hall')->assertNotFound();
});

it('toggles status and reorders facilities', function () {
    $a = Facility::create(['title' => 'A', 'status' => 'draft', 'sort_order' => 0]);
    $b = Facility::create(['title' => 'B', 'status' => 'draft', 'sort_order' => 1]);

    $this->patch("/admin/facilities/{$a->slug}/status", ['status' => 'published']);
    expect($a->fresh()->isPublished())->toBeTrue();

    $this->patch("/admin/facilities/{$b->slug}/move", ['direction' => 'up']);
    expect(Facility::ordered()->pluck('title')->all())->toBe(['B', 'A']);
});

it('cannot touch another school\'s facility or its photos', function () {
    $mine = Facility::create(['title' => 'Mine']);
    $other = $this->makeSchool('other');
    [$theirs, $theirImage] = app(CurrentSchool::class)->run($other, function () {
        $f = Facility::create(['title' => 'Theirs']);

        return [$f, $f->images()->create(['path' => 'schools/x/facilities/a.webp'])];
    });
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/facilities/theirs/edit')->assertNotFound();
    $this->delete('/admin/facilities/theirs')->assertNotFound();
    $this->put("/admin/facilities/{$mine->slug}/images/{$theirImage->id}", ['caption' => 'hacked'])->assertNotFound();
    $this->delete("/admin/facilities/{$mine->slug}/images/{$theirImage->id}")->assertNotFound();

    app(CurrentSchool::class)->run($other, fn () => expect(FacilityImage::find($theirImage->id)->caption)->toBeNull());
});

it('cannot edit a photo through a different facility of the same school', function () {
    $a = Facility::create(['title' => 'A']);
    $b = Facility::create(['title' => 'B']);
    $image = $b->images()->create(['path' => 'x.webp']);

    $this->put("/admin/facilities/{$a->slug}/images/{$image->id}", ['caption' => 'wrong'])->assertNotFound();
});

it('is unavailable when the facilities module is off', function () {
    app(ModuleManager::class)->override($this->school, 'facilities', false);
    $this->get('/admin/facilities')->assertNotFound();
});

it('renders the list, create and edit pages (with photos)', function () {
    $f = Facility::create(['title' => 'Lab', 'status' => 'published']);
    $f->images()->create(['path' => 'x.webp', 'caption' => 'Bench']);
    $this->get('/admin/facilities')->assertOk();
    $this->get('/admin/facilities/create')->assertOk()->assertDontSee('More photos');
    $this->get("/admin/facilities/{$f->slug}/edit")->assertOk()->assertSee('More photos')->assertSee('Bench');
});
