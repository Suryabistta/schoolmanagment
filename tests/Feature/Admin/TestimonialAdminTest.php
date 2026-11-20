<?php

use App\Models\Testimonial;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

it('shows a testimonial on the homepage only after approval', function () {
    $this->post('/admin/testimonials', ['name' => 'Rajendra Basnet', 'relationship' => 'Parent', 'body' => 'Great school.', 'status' => 'draft'])
        ->assertSessionHasNoErrors();
    $t = Testimonial::firstWhere('name', 'Rajendra Basnet');
    $this->get('/')->assertDontSee('Rajendra Basnet');

    $this->patch("/admin/testimonials/{$t->id}/status", ['status' => 'published'])->assertSessionHas('success');
    $this->get('/')->assertSee('Rajendra Basnet');
});

it('validates input', function () {
    $this->post('/admin/testimonials', [
        'name' => '', 'body' => str_repeat('a', 1001), 'status' => 'x',
        'photo' => UploadedFile::fake()->create('me.gif', 5, 'image/gif'),
    ])->assertSessionHasErrors(['name', 'body', 'status', 'photo']);
});

it('deletes a testimonial and its photo file', function () {
    Storage::fake('public');
    $this->post('/admin/testimonials', ['name' => 'Pooja', 'body' => 'Thanks', 'status' => 'published', 'photo' => UploadedFile::fake()->image('p.jpg')]);
    $t = Testimonial::firstWhere('name', 'Pooja');
    Storage::disk('public')->assertExists($t->photo);

    $this->delete("/admin/testimonials/{$t->id}")->assertRedirect('/admin/testimonials');
    expect(Testimonial::find($t->id))->toBeNull();
    Storage::disk('public')->assertMissing($t->photo);
});

it('reorders and filters', function () {
    // Distinctive names: the admin header shows the signed-in user's initial, so single letters are ambiguous.
    $a = Testimonial::create(['name' => 'Approved Parent', 'body' => 'x', 'status' => 'published', 'sort_order' => 0]);
    $b = Testimonial::create(['name' => 'Pending Alumnus', 'body' => 'y', 'status' => 'draft', 'sort_order' => 1]);

    $this->patch("/admin/testimonials/{$b->id}/move", ['direction' => 'up']);
    expect(Testimonial::ordered()->pluck('name')->all())->toBe(['Pending Alumnus', 'Approved Parent']);

    $this->get('/admin/testimonials?status=draft')->assertSee('Pending Alumnus')->assertDontSee('Approved Parent');
});

it('cannot touch another school\'s testimonial', function () {
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => Testimonial::create(['name' => 'Theirs', 'body' => 'x']));
    app(CurrentSchool::class)->set($this->school);

    $this->get("/admin/testimonials/{$theirs->id}/edit")->assertNotFound();
    $this->patch("/admin/testimonials/{$theirs->id}/status", ['status' => 'published'])->assertNotFound();
    $this->delete("/admin/testimonials/{$theirs->id}")->assertNotFound();
});

it('is unavailable when the testimonials module is off', function () {
    app(ModuleManager::class)->override($this->school, 'testimonials', false);
    $this->get('/admin/testimonials')->assertNotFound();
});

it('renders the list, create and edit pages', function () {
    $t = Testimonial::create(['name' => 'Hari', 'body' => 'Good']);
    $this->get('/admin/testimonials')->assertOk()->assertSee('Not approved');
    $this->get('/admin/testimonials/create')->assertOk()->assertSee('Only upload a photo with the person');
    $this->get("/admin/testimonials/{$t->id}/edit")->assertOk();
});
