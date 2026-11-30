<?php

use App\Enums\RsvpResponse;
use App\Models\Event;
use App\Models\EventReply;
use App\Models\Guardian;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00'); // a Monday
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->parent = Guardian::create(['name' => 'Durga Testkumar', 'phone' => '9801111111']);
    $this->sita->guardians()->attach($this->parent->id, ['relation' => 'mother', 'is_primary' => true, 'school_id' => $this->school->id]);
    $this->event = Event::create(['title' => 'Sports day', 'slug' => 'sports-day', 'status' => 'published', 'starts_at' => '2026-11-27 10:00:00', 'location' => 'Ground']);
});

afterEach(fn () => Carbon::setTestNow());

it('saves one reply per parent and replaces it when they change their mind', function () {
    Sanctum::actingAs($this->parent, ['portal']);

    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'going', 'attending' => 3])
        ->assertOk()->assertJsonPath('data.my_reply', ['response' => 'going', 'attending' => 3]);
    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'not_going', 'attending' => 3])
        ->assertOk()->assertJsonPath('data.my_reply', ['response' => 'not_going', 'attending' => null]);

    expect(EventReply::sole())->response->toBe(RsvpResponse::NotGoing)->guardian_id->toBe($this->parent->id);
});

it('shows parents their reply on the event list and in the calendar', function () {
    EventReply::factory()->maybe()->create(['event_id' => $this->event->id, 'guardian_id' => $this->parent->id, 'attending' => 2]);
    Sanctum::actingAs($this->parent, ['portal']);

    $this->getJson('/api/v1/portal/events')->assertOk()
        ->assertJsonPath('data.events.0.slug', 'sports-day')
        ->assertJsonPath('data.events.0.can_reply', true)
        ->assertJsonPath('data.events.0.my_reply', ['response' => 'maybe', 'attending' => 2])
        ->assertJsonPath('data.events.0.counts', null);
    $this->getJson('/api/v1/portal/calendar')->assertOk()->assertJsonPath('data.events.0.my_reply', 'maybe');
});

it('refuses replies to a cancelled or finished event', function (array $change, string $message) {
    $this->event->update($change);
    Sanctum::actingAs($this->parent, ['portal']);

    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'going'])
        ->assertUnprocessable()->assertJsonValidationErrors(['response' => $message]);
    expect(EventReply::count())->toBe(0);
})->with([
    'cancelled' => [['is_cancelled' => true], 'This event has been cancelled.'],
    'finished' => [['starts_at' => '2026-11-20 10:00:00'], 'This event is over.'],
]);

it('refuses more than ten people and an unknown answer', function () {
    Sanctum::actingAs($this->parent, ['portal']);

    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'going', 'attending' => 11])
        ->assertUnprocessable()->assertJsonValidationErrors(['attending' => 'The attending field must not be greater than 10.']);
    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'perhaps'])
        ->assertUnprocessable()->assertJsonValidationErrors(['response' => 'The selected response is invalid.']);
});

it('answers 404 for a draft event and for another school\'s event', function () {
    Event::create(['title' => 'Staff party', 'slug' => 'staff-party', 'status' => 'draft', 'starts_at' => '2026-11-28 10:00:00']);
    app(CurrentSchool::class)->run($this->makeSchool('everest'), fn () => Event::create(['title' => 'Picnic', 'slug' => 'picnic', 'status' => 'published', 'starts_at' => '2026-11-28 10:00:00']));
    Sanctum::actingAs($this->parent, ['portal']);

    $this->putJson('/api/v1/portal/events/staff-party/reply', ['response' => 'going'])->assertNotFound();
    $this->putJson('/api/v1/portal/events/picnic/reply', ['response' => 'going'])->assertNotFound();
});

it('gives school admins the counts and who replied', function () {
    EventReply::factory()->create(['event_id' => $this->event->id, 'guardian_id' => $this->parent->id, 'attending' => 3]);
    $ram = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9802222220']);
    $hari = Guardian::create(['name' => 'Hari Testkumar', 'phone' => '9802222221']);
    EventReply::factory()->maybe()->create(['event_id' => $this->event->id, 'guardian_id' => $ram->id, 'attending' => 2]);
    EventReply::factory()->notGoing()->create(['event_id' => $this->event->id, 'guardian_id' => $hari->id]);
    Sanctum::actingAs(schoolAdmin(), ['portal']);

    $this->getJson('/api/v1/portal/events')->assertOk()
        ->assertJsonPath('data.events.0.counts', ['going' => 1, 'maybe' => 1, 'not_going' => 1, 'attending' => 3, 'replies' => 3])
        ->assertJsonPath('data.events.0.can_reply', false);
    $replies = collect($this->getJson('/api/v1/portal/events/sports-day')->assertOk()->json('data.replies'));
    expect($replies->firstWhere('guardian', 'Durga Testkumar'))->toMatchArray(['children' => 'Sita', 'response' => 'going', 'attending' => 3]);

    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'going'])->assertForbidden();
});

it('shows the counts on the web event page', function () {
    EventReply::factory()->create(['event_id' => $this->event->id, 'guardian_id' => $this->parent->id, 'attending' => 4]);

    $this->actingAs(editor())->get(route('admin.events.edit', $this->event))
        ->assertOk()->assertSeeText('Replies from parents')->assertSeeText('4 people coming (families who said Going).');
});

it('forbids teachers, accountants and students', function ($account) {
    Sanctum::actingAs($account, ['portal']);

    $this->getJson('/api/v1/portal/events')->assertForbidden();
    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'going'])->assertForbidden();
})->with([
    'teacher' => fn () => teacher(),
    'accountant' => fn () => accountant(),
    'student' => fn () => $this->sita,
]);

it('answers 404 when the school does not use events', function () {
    app(ModuleManager::class)->override($this->school, 'events', false);
    Sanctum::actingAs($this->parent, ['portal']);

    $this->getJson('/api/v1/portal/events')->assertNotFound();
    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'going'])->assertNotFound();
});

it('turns replies off in the app when the school switches them off, keeping replies already given on the web', function () {
    EventReply::factory()->create(['event_id' => $this->event->id, 'guardian_id' => $this->parent->id, 'attending' => 4]);
    app(SettingsService::class)->set(['feature_event_replies' => '0']);

    foreach ([$this->parent, schoolAdmin()] as $account) {
        Sanctum::actingAs($account, ['portal']);
        $this->getJson('/api/v1/portal/events')->assertNotFound()->assertJsonPath('message', 'This school does not use this feature.');
        $this->getJson('/api/v1/portal/events/sports-day')->assertNotFound();
        expect($this->getJson('/api/v1/portal/overview')->json('data.features'))->toContain('events')->not->toContain('event_replies');
    }
    Sanctum::actingAs($this->parent, ['portal']);
    $this->putJson('/api/v1/portal/events/sports-day/reply', ['response' => 'not_going'])->assertNotFound();
    expect(EventReply::sole()->response)->toBe(RsvpResponse::Going);

    $this->actingAs(editor())->get(route('admin.events.edit', $this->event))->assertOk()
        ->assertSeeText('4 people coming (families who said Going).')
        ->assertSeeText('Event replies are switched off in Settings, so parents can no longer reply.');
    $other = Event::create(['title' => 'Science fair', 'slug' => 'science-fair', 'status' => 'published', 'starts_at' => '2026-11-28 10:00:00']);
    $this->actingAs(editor())->get(route('admin.events.edit', $other))->assertOk()->assertDontSeeText('Replies from parents');
});
