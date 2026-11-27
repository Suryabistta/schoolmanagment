<?php

use App\Jobs\AnnouncePublishedContent;
use App\Jobs\DeliverPushAnnouncement;
use App\Models\Notice;
use App\Models\PushMessage;
use App\Models\StaffMember;
use App\Services\ContentService;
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
