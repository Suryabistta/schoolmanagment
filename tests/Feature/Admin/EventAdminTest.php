<?php

use App\Models\Event;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

function eventData(array $overrides = []): array
{
    return [
        'title' => 'Sports day',
        'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        'status' => 'published',
        ...$overrides,
    ];
}

it('creates a published event with an image that shows on the public site', function () {
    Storage::fake('public');

    $this->post('/admin/events', eventData([
        'location' => 'School ground', 'description' => '<p>Fun</p><script>x()</script>',
        'image' => UploadedFile::fake()->image('e.jpg', 1200, 800),
    ]))->assertSessionHasNoErrors()->assertSessionHas('success', 'Event published.');

    $event = Event::firstWhere('slug', 'sports-day');
    expect($event->description)->not->toContain('<script');
    Storage::disk('public')->assertExists($event->image);
    expect($event->image)->toStartWith("schools/{$this->school->id}/events/");

    $this->get('/events')->assertSee('Sports day');
    $this->get('/events/sports-day')->assertOk()->assertSee('School ground');
});

it('validates dates and fields', function () {
    $this->post('/admin/events', eventData([
        'title' => '',
        'starts_at' => '2026-12-10T10:00',
        'ends_at' => '2026-12-09T10:00',
        'status' => 'live',
        'image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    ]))->assertSessionHasErrors(['title', 'ends_at', 'status', 'image']);

    $this->post('/admin/events', eventData(['starts_at' => '']))->assertSessionHasErrors('starts_at');
});

it('filters upcoming, past and draft events', function () {
    Event::create(['title' => 'Future fair', 'starts_at' => now()->addDays(5), 'status' => 'published']);
    Event::create(['title' => 'Old fair', 'starts_at' => now()->subMonth(), 'status' => 'published']);
    Event::create(['title' => 'Planned draft', 'starts_at' => now()->addDays(9), 'status' => 'draft']);

    $this->get('/admin/events')->assertOk()->assertSee('Future fair')->assertSee('Old fair')->assertSee('Planned draft');
    $this->get('/admin/events?show=upcoming')->assertSee('Future fair')->assertDontSee('Old fair');
    $this->get('/admin/events?show=past')->assertSee('Old fair')->assertDontSee('Future fair');
    $this->get('/admin/events?show=draft')->assertSee('Planned draft')->assertDontSee('Future fair');
    $this->get('/admin/events?q=old')->assertSee('Old fair')->assertDontSee('Future fair');
});

it('updates, cancels, toggles and deletes an event', function () {
    $event = Event::create(['title' => 'Concert', 'starts_at' => now()->addDay(), 'status' => 'published']);

    $this->put("/admin/events/{$event->slug}", eventData(['title' => 'Concert', 'slug' => 'concert', 'is_cancelled' => 1]))->assertSessionHasNoErrors();
    expect($event->fresh()->is_cancelled)->toBeTrue();
    $this->get('/events/concert')->assertSee('This event has been cancelled');

    $this->patch("/admin/events/{$event->slug}/status", ['status' => 'draft']);
    expect($event->fresh()->isPublished())->toBeFalse();
    $this->get('/events/concert')->assertNotFound();

    $this->delete("/admin/events/{$event->slug}")->assertRedirect('/admin/events');
    expect(Event::withTrashed()->find($event->id)->trashed())->toBeTrue();
});

it('cannot reach another school\'s event', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => Event::create(['title' => 'Theirs', 'starts_at' => now(), 'status' => 'published']));
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/events/theirs/edit')->assertNotFound();
    $this->put('/admin/events/theirs', eventData())->assertNotFound();
    $this->delete('/admin/events/theirs')->assertNotFound();
});

it('is unavailable when the events module is off', function () {
    app(ModuleManager::class)->override($this->school, 'events', false);

    $this->get('/admin/events')->assertNotFound();
});

it('requires sign-in', function () {
    auth()->logout();
    $this->get('/admin/events')->assertRedirect('/admin/login');
});
