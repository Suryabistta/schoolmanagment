<?php

use App\Models\Conversation;
use App\Models\Guardian;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Services\Messaging\ConversationService;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo(today()->setTime(11, 0)); // outside the default quiet hours (20:00–07:00)
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $this->parent = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
    $this->child->guardians()->attach($this->parent->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->child->school_id]);
    $this->teacher = teacher(['name' => 'Gita Miss']);
    $staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacher->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
});

it('lets a parent message the class teacher and the teacher reply, with pushes both ways', function () {
    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson('/api/v1/portal/messages')->assertOk()->assertJsonPath('data.can_start.0.teacher', 'Gita Miss');
    $id = $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'body' => 'Sita has a fever today.'])->assertCreated()->json('data.id');

    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson('/api/v1/portal/messages')->assertJsonPath('data.conversations.0.unread', 1);
    $this->getJson("/api/v1/portal/messages/{$id}")->assertOk()->assertJsonPath('data.messages.0.body', 'Sita has a fever today.')->assertJsonPath('data.can_reply', true);
    $this->postJson("/api/v1/portal/messages/{$id}", ['body' => 'Thank you, get well soon.'])->assertCreated();

    expect(collect($this->fcm->sent)->pluck('topic')->all())->toBe([
        ConversationService::userTopic($this->teacher),
        ConversationService::guardianTopic($this->parent),
    ]);
    expect(Conversation::find($id)->guardian_unread)->toBe(1);
});

it('keeps conversations private and teachers to their own students', function () {
    $conversation = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Hello');

    $otherTeacher = teacher();
    StaffMember::create(['name' => 'Other', 'user_id' => $otherTeacher->id, 'status' => 'active']);
    Sanctum::actingAs($otherTeacher, ['portal']);
    $this->getJson("/api/v1/portal/messages/{$conversation->id}")->assertForbidden();
    $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'guardian' => $this->parent->id, 'body' => 'Hi'])->assertForbidden();

    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $this->getJson("/api/v1/portal/messages/{$conversation->id}")->assertOk()->assertJsonPath('data.can_reply', false); // read-only

    $stranger = Guardian::create(['name' => 'X', 'phone' => '9811111111']);
    Sanctum::actingAs($stranger, ['portal']);
    $this->getJson("/api/v1/portal/messages/{$conversation->id}")->assertForbidden();
    $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'body' => 'Hi'])->assertForbidden();
});

it('lists a teacher\'s own students and their parents, and lets the teacher start a conversation', function () {
    makeStudent('Mina', $this->s['g5b'], $this->s['year']); // not this teacher's section
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/messages/contacts')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.student', $this->child->fullName())
        ->assertJsonPath('data.0.guardians.0.name', 'Ram');
    $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'guardian' => $this->parent->id, 'body' => 'Please meet me on Friday.'])->assertCreated();
    expect(collect($this->fcm->sent)->last()['topic'])->toBe(ConversationService::guardianTopic($this->parent))
        ->and(collect($this->fcm->sent)->last()['body'])->not->toContain('Friday'); // no message text on the lock screen

    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson('/api/v1/portal/messages/contacts')->assertForbidden();
});

it('closes a conversation when the parent is unlinked, and shows admins every conversation read-only', function () {
    $conversation = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Hello');
    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $this->getJson('/api/v1/portal/messages')->assertOk()->assertJsonPath('data.conversations.0.id', $conversation->id);

    $this->child->guardians()->detach($this->parent->id);
    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson("/api/v1/portal/messages/{$conversation->id}")->assertOk()->assertJsonPath('data.closed', true)->assertJsonPath('data.can_reply', false);
    $this->postJson("/api/v1/portal/messages/{$conversation->id}", ['body' => 'Hi'])->assertStatus(422);
});

it('counts unread messages for the overview badge', function () {
    app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Hello');
    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson('/api/v1/portal/overview')->assertOk()->assertJsonPath('data.unread_messages', 1);
});

it('lets a parent write to a subject teacher and attach a photo', function () {
    Storage::fake('local');
    $subjectUser = teacher(['name' => 'Hari Sir']);
    $staff = StaffMember::create(['name' => 'Hari Sir', 'user_id' => $subjectUser->id, 'status' => 'active']);
    $subject = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Science', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    SubjectTeacher::create(['academic_year_id' => $this->s['year']->id, 'subject_id' => $subject->id, 'section_id' => $this->s['g5a']->id, 'staff_id' => $staff->id]);

    Sanctum::actingAs($this->parent, ['portal']);
    $this->getJson('/api/v1/portal/messages')->assertJsonPath('data.can_start.0.teachers.1.name', 'Hari Sir')->assertJsonPath('data.can_start.0.teachers.1.role', 'Science');
    $id = $this->post('/api/v1/portal/messages', ['student' => $this->child->id, 'teacher' => $subjectUser->id, 'photo' => UploadedFile::fake()->image('note.jpg', 800, 600)], ['Accept' => 'application/json'])
        ->assertCreated()->json('data.id');
    expect(Conversation::find($id)->user_id)->toBe($subjectUser->id);
    $this->getJson("/api/v1/portal/messages/{$id}")->assertJsonPath('data.messages.0.body', null)
        ->assertJson(fn ($j) => $j->whereType('data.messages.0.photo_url', 'string')->etc());

    $stranger = teacher();
    $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'teacher' => $stranger->id, 'body' => 'x'])->assertForbidden();
});

it('rejects a chat photo with more pixels than can be decoded, however small the file', function () {
    Storage::fake('local');
    Sanctum::actingAs($this->parent, ['portal']);

    $this->post('/api/v1/portal/messages', ['student' => $this->child->id, 'photo' => pngDeclaring(8000, 8000)], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo' => 'The photo is too large to process.']);

    expect(Conversation::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('does not buzz teachers in quiet hours', function () {
    $this->travelTo(now()->setTime(22, 30));
    app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Late question');
    expect($this->fcm->sent)->toBe([]);
    $this->travelBack();
});

it('lets a teacher send a class notice to their own section only, with a daily limit', function () {
    Sanctum::actingAs($this->teacher, ['portal']);
    $this->getJson('/api/v1/portal/broadcast')->assertOk()->assertJsonPath('data.sections.0.id', $this->s['g5a']->id)->assertJsonPath('data.remaining_today', 5);
    $this->postJson('/api/v1/portal/broadcast', ['section' => $this->s['g5a']->id, 'title' => 'Picnic', 'body' => 'Bring lunch'])->assertCreated();
    expect(collect($this->fcm->sent)->last()['topic'])->toBe(PushService::sectionTopic($this->s['g5a']));
    $this->postJson('/api/v1/portal/broadcast', ['section' => $this->s['g5b']->id, 'title' => 'x', 'body' => 'x'])->assertForbidden();
});

it('shows teachers their conversations on the web and lets them reply', function () {
    $c = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Hello from the app');
    $this->actingAs($this->teacher)->get(route('admin.messages.index'))->assertOk()->assertSee('Ram');
    $this->actingAs($this->teacher)->get(route('admin.messages.show', $c))->assertOk()->assertSee('Hello from the app');
    $this->actingAs($this->teacher)->post(route('admin.messages.reply', $c), ['body' => 'Reply from the web'])->assertRedirect();
    expect($c->messages()->latest('id')->value('body'))->toBe('Reply from the web');

    $this->actingAs(schoolAdmin())->get(route('admin.messages.show', $c))->assertOk()->assertDontSee('Write a reply');
    $this->actingAs(accountant())->get(route('admin.messages.index'))->assertForbidden();
});
