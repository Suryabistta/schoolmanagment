<?php

use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(editor());
});

function album(array $attributes = []): GalleryAlbum
{
    return GalleryAlbum::create(['title' => 'Annual day', 'status' => 'published', ...$attributes]);
}

it('creates an album with a category and linked event', function () {
    $category = GalleryCategory::firstWhere('name', 'Annual Function');
    $event = Event::create(['title' => 'Annual function', 'starts_at' => now()->subDay(), 'status' => 'published']);

    $this->post('/admin/gallery', [
        'title' => 'Annual function 2083', 'category_id' => $category->id, 'event_id' => $event->id,
        'album_date' => '2026-11-01', 'status' => 'published',
    ])->assertSessionHasNoErrors();

    $album = GalleryAlbum::firstWhere('slug', 'annual-function-2083');
    expect($album->category_id)->toBe($category->id)->and($album->event_id)->toBe($event->id);
    $this->get('/admin/gallery')->assertOk()->assertSee('Annual function 2083');
});

it('rejects a category or event from another school', function () {
    $other = $this->makeSchool('other');
    [$cat, $event] = app(CurrentSchool::class)->run($other, fn () => [
        GalleryCategory::create(['name' => 'Theirs']),
        Event::create(['title' => 'Their event', 'starts_at' => now(), 'status' => 'published']),
    ]);
    app(CurrentSchool::class)->set($this->school);

    $this->post('/admin/gallery', ['title' => 'X', 'status' => 'draft', 'category_id' => $cat->id, 'event_id' => $event->id])
        ->assertSessionHasErrors(['category_id', 'event_id']);
});

it('uploads several photos with thumbnails in the school folder', function () {
    $album = album();

    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => [
        UploadedFile::fake()->image('a.jpg', 2400, 1600),
        UploadedFile::fake()->image('b.png', 800, 800),
    ]])->assertSessionHas('success', '2 photos added.');

    $items = $album->items()->get();
    expect($items)->toHaveCount(2)->and($items->pluck('sort_order')->all())->toBe([1, 2]);
    foreach ($items as $item) {
        expect($item->path)->toStartWith("schools/{$this->school->id}/gallery/")
            ->and($item->thumb_path)->toContain('/thumbs/');
        Storage::disk('public')->assertExists([$item->path, $item->thumb_path]);
    }

    $this->get("/gallery/{$album->slug}")->assertOk()->assertSee($items->first()->thumbUrl());
});

it('validates photo uploads', function () {
    $album = album();

    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => [UploadedFile::fake()->create('evil.php', 5, 'application/x-php')]])
        ->assertSessionHasErrors('photos.0');
    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => [UploadedFile::fake()->image('huge.jpg')->size(9000)]])
        ->assertSessionHasErrors('photos.0');
    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 10, 10), range(1, 31))])
        ->assertSessionHasErrors('photos');
    $this->post("/admin/gallery/{$album->slug}/items/photos", [])->assertSessionHasErrors('photos');

    expect(GalleryImage::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('rejects photos with more pixels than can be decoded, however small the file', function () {
    $album = album();

    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => [pngDeclaring(9000, 9000)]])
        ->assertSessionHasErrors(['photos.0' => 'The photos.0 is too large to process. Use an image of at most 16 megapixels (for example 4000 × 4000 pixels), with no side longer than 8000 pixels.']);

    expect(GalleryImage::count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('adds videos only from YouTube or Vimeo', function () {
    $album = album();

    $this->post("/admin/gallery/{$album->slug}/items/video", ['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'caption' => 'Dance'])
        ->assertSessionHasNoErrors();
    $this->post("/admin/gallery/{$album->slug}/items/video", ['video_url' => 'https://evil.example.com/video.mp4'])->assertSessionHasErrors('video_url');
    $this->post("/admin/gallery/{$album->slug}/items/video", ['video_url' => 'javascript:alert(1)'])->assertSessionHasErrors('video_url');

    expect($album->items()->where('type', 'video')->count())->toBe(1);
});

it('edits captions, reorders, sets the cover and deletes items', function () {
    $album = album();
    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]);
    [$first, $second] = $album->items()->get()->all();

    $this->put("/admin/gallery/{$album->slug}/items/{$first->id}", ['caption' => 'Opening dance'])->assertSessionHasNoErrors();
    expect($first->fresh()->caption)->toBe('Opening dance');

    $this->patch("/admin/gallery/{$album->slug}/items/{$second->id}/move", ['direction' => 'up']);
    expect($album->items()->pluck('id')->all())->toBe([$second->id, $first->id]);

    $this->patch("/admin/gallery/{$album->slug}/items/{$first->id}/cover")->assertSessionHas('success');
    expect($album->fresh()->cover_image_id)->toBe($first->id);

    $this->delete("/admin/gallery/{$album->slug}/items/{$first->id}")->assertSessionHas('success');
    expect(GalleryImage::find($first->id))->toBeNull()->and($album->fresh()->cover_image_id)->toBeNull();
    Storage::disk('public')->assertMissing([$first->path, $first->thumb_path]);
});

it('does not accept an item from another album', function () {
    $album = album();
    $otherAlbum = album(['title' => 'Sports week']);
    $foreignItem = GalleryImage::create(['album_id' => $otherAlbum->id, 'type' => 'image', 'path' => 'x.webp']);

    $this->patch("/admin/gallery/{$album->slug}/items/{$foreignItem->id}/cover")->assertNotFound();
    $this->delete("/admin/gallery/{$album->slug}/items/{$foreignItem->id}")->assertNotFound();
    expect($album->fresh()->cover_image_id)->toBeNull()->and(GalleryImage::find($foreignItem->id))->not->toBeNull();
});

it('does not use a video as the cover', function () {
    $album = album();
    $video = GalleryImage::create(['album_id' => $album->id, 'type' => 'video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

    $this->patch("/admin/gallery/{$album->slug}/items/{$video->id}/cover")->assertStatus(422);
});

it('reorders albums and toggles publication', function () {
    $a = album(['title' => 'First', 'sort_order' => 0]);
    $b = album(['title' => 'Second', 'sort_order' => 1]);

    $this->patch("/admin/gallery/{$b->slug}/move", ['direction' => 'up']);
    expect(GalleryAlbum::orderBy('sort_order')->pluck('title')->all())->toBe(['Second', 'First']);

    $this->patch("/admin/gallery/{$a->slug}/status", ['status' => 'draft']);
    $this->get('/gallery')->assertDontSee('First')->assertSee('Second');
});

it('soft-deletes an album and keeps its files', function () {
    $album = album();
    $this->post("/admin/gallery/{$album->slug}/items/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]]);
    $item = $album->items()->first();

    $this->delete("/admin/gallery/{$album->slug}")->assertRedirect('/admin/gallery');

    expect(GalleryAlbum::withTrashed()->find($album->id)->trashed())->toBeTrue();
    Storage::disk('public')->assertExists($item->path);
    $this->get("/gallery/{$album->slug}")->assertNotFound();
});

it('cannot reach another school\'s album or items', function () {
    $other = $this->makeSchool('other');
    [$theirAlbum, $theirItem] = app(CurrentSchool::class)->run($other, function () {
        $a = GalleryAlbum::create(['title' => 'Theirs', 'status' => 'published']);

        return [$a, GalleryImage::create(['album_id' => $a->id, 'type' => 'image', 'path' => 'x.webp'])];
    });
    app(CurrentSchool::class)->set($this->school);
    $mine = album();

    $this->get('/admin/gallery/theirs/edit')->assertNotFound();
    $this->post('/admin/gallery/theirs/items/photos', ['photos' => [UploadedFile::fake()->image('a.jpg')]])->assertNotFound();
    $this->delete("/admin/gallery/{$mine->slug}/items/{$theirItem->id}")->assertNotFound();
    $this->delete('/admin/gallery/theirs')->assertNotFound();
});

it('is unavailable when the gallery module is off', function () {
    app(ModuleManager::class)->override($this->school, 'gallery', false);

    $this->get('/admin/gallery')->assertNotFound();
});

it('shows the album edit page with its items', function () {
    $album = album();
    GalleryImage::create(['album_id' => $album->id, 'type' => 'video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'caption' => 'School song']);

    $this->get("/admin/gallery/{$album->slug}/edit")->assertOk()->assertSee('School song')->assertSee('Add photos');
    $this->get('/admin/gallery/create')->assertOk();
});
