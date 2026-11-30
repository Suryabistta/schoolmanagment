<?php

use App\Jobs\SendMessagePush;
use App\Models\Guardian;
use App\Models\ParentMeeting;
use App\Models\ParentMeetingBooking;
use App\Models\PermissionSlip;
use App\Models\StaffMember;
use App\Services\Dashboard\RoleDashboard;
use App\Services\MediaService;
use App\Services\Meetings\MeetingService;
use App\Services\Messaging\ConversationService;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

/*
| Parent–teacher messages (chat), parent–teacher meetings and permission slips are modules of their own on top
| of the app sign-in (portal). A school without one gets 404s from its endpoints, sends no pushes for it, and
| the app and the admin panel show no entry for it.
*/

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 11:00:00'); // a Monday, outside the message quiet hours
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->parent = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9801234567']);
    $this->child->guardians()->attach($this->parent->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->school->id]);
    $this->teacher = teacher(['name' => 'Gita Miss']);
    $staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacher->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    $this->switchOff = fn (string $module) => app(ModuleManager::class)->override($this->school, $module, false);
});

afterEach(fn () => Carbon::setTestNow());

it('lists the module in the app\'s features only while it is on', function (string $module) {
    Sanctum::actingAs($this->parent, ['portal']);
    expect($this->getJson('/api/v1/me')->json('data.features'))->toContain($module);

    ($this->switchOff)($module);

    expect($this->getJson('/api/v1/me')->json('data.features'))->not->toContain($module)
        ->and($this->getJson('/api/v1/portal/overview')->json('data.features'))->not->toContain($module);
})->with(['chat', 'meetings', 'permission_slips']);

it('closes parent–teacher messages in the app and the admin panel when chat is off', function () {
    $conversation = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Sita has a fever.');
    $this->actingAs($this->teacher)->get('/admin')->assertOk()->assertSee('Parent messages');

    ($this->switchOff)('chat');

    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson('/api/v1/portal/messages')->assertNotFound();
    $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'body' => 'Hello'])->assertNotFound();
    $this->getJson("/api/v1/portal/messages/{$conversation->id}")->assertNotFound();
    $this->postJson("/api/v1/portal/messages/{$conversation->id}", ['body' => 'Hello again'])->assertNotFound();
    $this->get(MediaService::signedRoute('media.message-photo', ['message' => $conversation->messages()->value('id')]))->assertNotFound();

    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson('/api/v1/portal/messages/contacts')->assertNotFound();
    $this->getJson('/api/v1/portal/overview')->assertOk()->assertJsonPath('data.unread_messages', 0); // 1 waiting, not shown

    $this->actingAs($this->teacher)->get(route('admin.messages.index'))->assertNotFound();
    $this->actingAs($this->teacher)->get(route('admin.messages.show', $conversation))->assertNotFound();
    $this->actingAs($this->teacher)->get('/admin')->assertOk()->assertDontSee('Parent messages');
});

it('leaves the unread messages out of the dashboards when chat is off', function () {
    app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Sita has a fever.');
    $dashboard = app(RoleDashboard::class);
    expect($dashboard->teacher($this->teacher)['messages'])->toBe(1)
        ->and(collect($dashboard->needsAttention(schoolAdmin()))->pluck('key'))->toContain('messages');

    ($this->switchOff)('chat');

    expect($dashboard->teacher($this->teacher)['messages'])->toBeNull()
        ->and(collect($dashboard->needsAttention(schoolAdmin()))->pluck('key'))->not->toContain('messages')
        ->and(collect($dashboard->needsAttention($this->teacher))->pluck('key'))->not->toContain('messages');
});

it('sends no message push once chat is off, not even one queued before', function () {
    $conversation = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Sita has a fever.');
    expect($this->fcm->sent)->toHaveCount(1);

    ($this->switchOff)('chat');
    runAsWorker(new SendMessagePush($this->school->id, $conversation->id, 'guardian'));

    expect($this->fcm->sent)->toHaveCount(1);
});

it('closes parent–teacher meetings, their push and their reminders when the module is off', function () {
    $meeting = ParentMeeting::factory()->create(['teacher_id' => $this->teacher->id]); // Wednesday 10:00–12:00
    $meeting->sections()->attach($this->s['g5a']->id, ['school_id' => $this->school->id]);
    $booking = ParentMeetingBooking::create(['parent_meeting_id' => $meeting->id, 'student_id' => $this->child->id, 'guardian_id' => $this->parent->id, 'slot_at' => $meeting->starts_at]);
    ($this->switchOff)('meetings');

    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson('/api/v1/portal/meetings')->assertNotFound();
    $this->getJson('/api/v1/portal/meetings/options')->assertNotFound();
    $this->postJson('/api/v1/portal/meetings', ['date' => '2026-11-30', 'start' => '13:00', 'end' => '14:00', 'slot_minutes' => 10, 'sections' => [$this->s['g5a']->id]])->assertNotFound();
    $this->getJson("/api/v1/portal/meetings/{$meeting->id}")->assertNotFound();
    Sanctum::actingAs($this->parent, ['portal']);
    $this->postJson("/api/v1/portal/meetings/{$meeting->id}/book", ['student' => $this->child->id, 'slot' => '10:10'])->assertNotFound();
    $this->postJson("/api/v1/portal/meetings/bookings/{$booking->id}/cancel")->assertNotFound();

    app(MeetingService::class)->create($this->teacher, $this->teacher, ['date' => '2026-11-30', 'start' => '13:00', 'end' => '14:00', 'slot_minutes' => 10], collect([$this->s['g5a']->load('schoolClass')]));
    Carbon::setTestNow($meeting->starts_at->copy()->subDay()->setTime(17, 0));
    $this->artisan('meetings:send-reminders')->assertSuccessful();

    expect($this->fcm->sent)->toBe([]);
});

it('closes permission slips when the module is off', function () {
    $slip = PermissionSlip::factory()->create();
    ($this->switchOff)('permission_slips');

    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $this->getJson('/api/v1/portal/slips')->assertNotFound();
    $this->getJson('/api/v1/portal/slips/options')->assertNotFound();
    $this->postJson('/api/v1/portal/slips', ['title' => 'Picnic', 'due_on' => '2026-11-30'])->assertNotFound();
    $this->getJson("/api/v1/portal/slips/{$slip->id}")->assertNotFound();
    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson('/api/v1/portal/slips')->assertNotFound();
    $this->postJson("/api/v1/portal/slips/{$slip->id}/respond", ['student' => $this->child->id, 'decision' => 'allow'])->assertNotFound();
});

it('keeps the other two modules working when one is off', function () {
    ($this->switchOff)('chat');
    Sanctum::actingAs($this->parent, ['portal']);

    $this->getJson('/api/v1/portal/meetings')->assertOk();
    $this->getJson('/api/v1/portal/slips')->assertOk();
});
