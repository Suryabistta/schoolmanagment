<?php

use App\Jobs\AnnouncePublishedContent;
use App\Jobs\DeliverPushAnnouncement;
use App\Jobs\SendLeaveDecisionPush;
use App\Jobs\SendMessagePush;
use App\Jobs\SendStaffAlert;
use App\Models\Conversation;
use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\Notice;
use App\Models\PushMessage;
use App\Models\StaffMember;
use App\Services\ContentService;
use App\Services\Leave\LeaveService;
use App\Services\Messaging\ConversationService;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
});

function publishedNotice(string $title): Notice
{
    return app(ContentService::class)->save(new Notice, ['title' => $title, 'status' => 'published', 'published_at' => now()->subMinute()]);
}

it('queues the app notification when a notice is published instead of sending it during the request', function () {
    Queue::fake([AnnouncePublishedContent::class]);

    $notice = publishedNotice('Exam routine published');

    Queue::assertPushed(AnnouncePublishedContent::class, fn (AnnouncePublishedContent $job) => $job->schoolId === $this->school->id
        && $job->contentType === Notice::class
        && $job->contentId === $notice->id);
    expect($this->fcm->sent)->toBe([])
        ->and(PushMessage::count())->toBe(0);
});

it('announces published content for its own school only when run by the worker', function () {
    Queue::fake([AnnouncePublishedContent::class]);
    $notice = publishedNotice('Exam routine published');
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => publishedNotice('Their notice'));

    $leftCurrent = runAsWorker(new AnnouncePublishedContent($this->school->id, Notice::class, $notice->id));
    runAsWorker(new AnnouncePublishedContent($this->school->id, Notice::class, $theirs->id));

    expect($leftCurrent)->toBeNull()
        ->and(collect($this->fcm->sent)->pluck('topic')->all())->toBe([PushService::topic($this->school, 'notices')])
        ->and(PushMessage::sole()->pushable_id)->toBe($notice->id);
});

describe('class notices from the app', function () {
    beforeEach(function () {
        $this->s = schoolStructure();
        $this->teacher = teacher();
        $staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacher->id, 'status' => 'active']);
        $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    });

    it('queues the notice and answers straight away with a pending status', function () {
        Queue::fake([DeliverPushAnnouncement::class]);
        Sanctum::actingAs($this->teacher, ['portal']);

        $this->postJson('/api/v1/portal/broadcast', ['section' => $this->s['g5a']->id, 'title' => 'Picnic', 'body' => 'Bring lunch'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $message = PushMessage::sole();
        expect($message->status)->toBe('pending')
            ->and($this->fcm->sent)->toBe([]);
        Queue::assertPushed(DeliverPushAnnouncement::class, fn (DeliverPushAnnouncement $job) => $job->schoolId === $this->school->id
            && $job->pushMessageId === $message->id);
    });

    it('delivers a queued notice to the section\'s families when run by the worker', function () {
        Queue::fake([DeliverPushAnnouncement::class]);
        $message = app(PushService::class)->queueAnnouncement('Picnic', 'Bring lunch', $this->teacher, section: $this->s['g5a']);

        $leftCurrent = runAsWorker(new DeliverPushAnnouncement($this->school->id, $message->id));

        expect($leftCurrent)->toBeNull()
            ->and(collect($this->fcm->sent)->pluck('topic')->all())->toBe([PushService::sectionTopic($this->s['g5a'])])
            ->and($message->fresh()->status)->toBe('sent');
    });
});

describe('announcements from the admin page', function () {
    it('queues the announcement and says it goes out in a moment', function () {
        Queue::fake([DeliverPushAnnouncement::class]);

        $this->actingAs(schoolAdmin())->post(route('admin.push.store'), ['title' => 'School closed tomorrow', 'body' => 'Heavy rainfall.'])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('success', 'Queued for everyone with the app — it goes out in a moment.');

        $message = PushMessage::sole();
        expect($message->status)->toBe('pending')
            ->and($this->fcm->sent)->toBe([]);
        Queue::assertPushed(DeliverPushAnnouncement::class, fn (DeliverPushAnnouncement $job) => $job->schoolId === $this->school->id
            && $job->pushMessageId === $message->id);
        $this->get(route('admin.push.index'))->assertOk()->assertSee('Queued');
    });

    it('says the announcement was saved but not sent when Firebase is not set up', function () {
        $this->app->instance(FcmClient::class, new FcmClient);
        config(['services.fcm.credentials' => null]);

        $this->actingAs(schoolAdmin())->post(route('admin.push.store'), ['title' => 'School closed tomorrow', 'body' => 'Heavy rainfall.'])
            ->assertRedirect(route('admin.push.index'))
            ->assertSessionHas('error', 'Saved, but not sent: push notifications are not set up on the server yet.');

        expect(PushMessage::sole()->status)->toBe('skipped');
    });
});

describe('parent–teacher messages and leave decisions', function () {
    beforeEach(function () {
        $this->travelTo(today()->setTime(11, 0)); // outside the default quiet hours (20:00–07:00)
        $this->s = schoolStructure();
        $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
        $this->parent = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
        $this->child->guardians()->attach($this->parent->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->child->school_id]);
        $this->teacher = teacher(['name' => 'Gita Miss']);
        $staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacher->id, 'status' => 'active']);
        $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    });

    it('queues the push for a new message instead of calling Firebase in the request', function () {
        Queue::fake([SendMessagePush::class]);
        Sanctum::actingAs($this->parent, ['portal']);

        $id = $this->postJson('/api/v1/portal/messages', ['student' => $this->child->id, 'body' => 'Sita has a fever today.'])->assertCreated()->json('data.id');

        expect($this->fcm->sent)->toBe([]);
        Queue::assertPushed(SendMessagePush::class, fn (SendMessagePush $job) => $job->schoolId === $this->school->id
            && $job->conversationId === $id && $job->side === 'guardian');
    });

    it('pushes a new message to the other side when run by the worker', function () {
        Queue::fake([SendMessagePush::class]);
        $conversation = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Hello');

        $leftCurrent = runAsWorker(new SendMessagePush($this->school->id, $conversation->id, 'guardian'));
        runAsWorker(new SendMessagePush($this->school->id, $conversation->id, 'staff'));

        expect($leftCurrent)->toBeNull()
            ->and(collect($this->fcm->sent)->pluck('topic')->all())->toBe([
                ConversationService::userTopic($this->teacher->fresh()),
                ConversationService::guardianTopic($this->parent->fresh()),
            ])
            ->and($this->fcm->sent[0]['data'])->toBe(['type' => 'message', 'conversation' => (string) $conversation->id]);
    });

    it('does not push another school\'s conversation when run by the worker', function () {
        $conversation = app(ConversationService::class)->startByGuardian($this->parent, $this->child, 'Hello');
        $this->fcm->sent = [];
        $other = $this->makeSchool('other');

        runAsWorker(new SendMessagePush($other->id, $conversation->id, 'guardian'));

        expect($this->fcm->sent)->toBe([])
            ->and(Conversation::count())->toBe(1);
    });

    it('queues the family\'s push when leave is decided, and the worker sends it', function () {
        Queue::fake([SendLeaveDecisionPush::class, SendStaffAlert::class]); // the request's staff alert is queued too
        $leave = app(LeaveService::class)->requestForStudent($this->parent, $this->child, today()->addDay(), today()->addDays(2), 'Family wedding');

        app(LeaveService::class)->decide($this->teacher, $leave, true, 'Enjoy');

        expect($this->fcm->sent)->toBe([]);
        Queue::assertPushed(SendLeaveDecisionPush::class, fn (SendLeaveDecisionPush $job) => $job->schoolId === $this->school->id
            && $job->leaveRequestId === $leave->id);

        $leftCurrent = runAsWorker(new SendLeaveDecisionPush($this->school->id, $leave->id));

        expect($leftCurrent)->toBeNull()
            ->and($this->fcm->sent)->toHaveCount(1)
            ->and($this->fcm->sent[0]['topic'])->toBe(PushService::studentTopic($this->child->fresh()))
            ->and($this->fcm->sent[0]['title'])->toBe('Leave approved for Sita')
            ->and(LeaveRequest::sole()->status)->toBe('approved');
    });
});
