<?php

use App\Enums\PublishStatus;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Notice;
use App\Models\PushMessage;
use App\Services\ContentService;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Writes a throwaway service-account key and fakes Google's token + FCM endpoints. */
function fakeFirebase(int $fcmStatus = 200): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);
    $path = sys_get_temp_dir().'/fcm-test-'.getmypid().'.json';
    file_put_contents($path, json_encode([
        'type' => 'service_account', 'project_id' => 'school-app', 'client_email' => 'push@school-app.iam.gserviceaccount.com',
        'private_key' => $pem, 'token_uri' => 'https://oauth2.googleapis.com/token',
    ]));
    config(['services.fcm.credentials' => $path]);

    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
        'fcm.googleapis.com/*' => $fcmStatus === 200
            ? Http::response(['name' => 'projects/school-app/messages/1'])
            : Http::response(['error' => ['message' => 'Topic quota exceeded']], $fcmStatus),
    ]);
}

function publishNotice(string $title = 'Exam routine published'): Notice
{
    return app(ContentService::class)->save(new Notice, ['title' => $title, 'status' => 'published', 'published_at' => now()->subMinute()]);
}

it('sends a notification to the school\'s topic when a notice is published', function () {
    fakeFirebase();
    app(SettingsService::class)->set(['school_name' => 'Test School']);

    $notice = publishNotice();

    $message = PushMessage::sole();
    expect($message->status)->toBe('sent')
        ->and($message->pushable->is($notice))->toBeTrue()
        ->and($message->body)->toBe('New notice: Exam routine published');

    Http::assertSent(function (Request $request) {
        if (! str_contains($request->url(), 'fcm.googleapis.com')) {
            return false;
        }
        $m = $request['message'];

        return $request->url() === 'https://fcm.googleapis.com/v1/projects/school-app/messages:send'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $m['topic'] === 'school-'.test()->school->id.'-notices'
            && $m['notification']['title'] === 'Test School'
            && $m['data']['type'] === 'notice'
            && $m['data']['slug'] === 'exam-routine-published'
            && $m['data']['api_url'] === 'http://test.localhost/api/v1/notices/exam-routine-published';
    });
});

it('signs a valid JWT for Google', function () {
    fakeFirebase();
    publishNotice();

    Http::assertSent(function (Request $request) {
        if (! str_contains($request->url(), 'oauth2')) {
            return false;
        }
        [$header, $claims] = array_map(fn ($p) => json_decode(base64_decode(strtr($p, '-_', '+/')), true), explode('.', $request['assertion']));

        return $header['alg'] === 'RS256' && $claims['scope'] === 'https://www.googleapis.com/auth/firebase.messaging'
            && $claims['iss'] === 'push@school-app.iam.gserviceaccount.com';
    });
});

it('announces each item only once, even when it is re-published', function () {
    fakeFirebase();
    $notice = publishNotice();

    app(ContentService::class)->setStatus($notice, PublishStatus::Draft);
    app(ContentService::class)->setStatus($notice->fresh(), PublishStatus::Published);

    expect(PushMessage::count())->toBe(1);
});

it('respects the per-type switches and the push module', function () {
    fakeFirebase();

    app(ContentService::class)->save(new NewsArticle, ['title' => 'News item', 'status' => 'published', 'published_at' => now()]);
    expect(PushMessage::count())->toBe(0); // news is off by default

    app(ModuleManager::class)->override($this->school, 'push', false);
    publishNotice();
    expect(PushMessage::count())->toBe(0);
    Http::assertNothingSent();
});

it('never blocks publishing when Firebase fails or is not set up', function () {
    config(['services.fcm.credentials' => null]);
    publishNotice('Unconfigured');
    expect(PushMessage::sole()->status)->toBe('skipped');

    fakeFirebase(500);
    $event = app(ContentService::class)->save(new Event, ['title' => 'Sports week', 'status' => 'published', 'starts_at' => now()->addWeek()]);

    expect($event->exists)->toBeTrue()
        ->and(PushMessage::where('channel', 'events')->sole())
        ->status->toBe('failed')
        ->error->toContain('Topic quota exceeded');
});

it('announces scheduled notices once they go live', function () {
    fakeFirebase();
    $notice = app(ContentService::class)->save(new Notice, ['title' => 'Holiday', 'status' => 'published', 'published_at' => now()->addHour()]);
    expect(PushMessage::count())->toBe(0);

    $this->travel(61)->minutes();
    $this->artisan('push:send-scheduled')->assertSuccessful();
    $this->artisan('push:send-scheduled')->assertSuccessful();

    expect(PushMessage::sole()->pushable_id)->toBe($notice->id);
});

it('does not push a school\'s old archive when push is first switched on', function () {
    fakeFirebase();
    app(ModuleManager::class)->override($this->school, 'push', false);
    Notice::create(['title' => 'Old', 'status' => 'published', 'published_at' => now()->subDays(3)]);
    app(ModuleManager::class)->override($this->school, 'push', true);

    $this->artisan('push:send-scheduled');

    expect(PushMessage::count())->toBe(0);
});

it('lets a school admin send an announcement and limits how many per day', function () {
    fakeFirebase();
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.push.store'), ['title' => 'School closed tomorrow', 'body' => 'Heavy rainfall. Classes resume on Tuesday.'])
        ->assertRedirect(route('admin.push.index'))->assertSessionHas('success');

    $message = PushMessage::sole();
    expect($message->channel)->toBe('announcements')->and($message->sent_by)->not->toBeNull();
    Http::assertSent(fn (Request $r) => str_contains($r->url(), 'fcm') && $r['message']['topic'] === 'school-'.test()->school->id.'-announcements');

    foreach (range(1, 9) as $i) {
        PushMessage::create(['channel' => 'announcements', 'title' => "T{$i}", 'body' => 'B', 'status' => 'sent']);
    }
    $this->post(route('admin.push.store'), ['title' => 'Eleventh', 'body' => 'Too many'])->assertSessionHasErrors('body');
});

it('shows the page and saves the automatic switches', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.push.index'))->assertOk()->assertSee('Send an announcement')->assertSee('not set up on the server');

    $this->put(route('admin.push.settings'), ['push_auto_notices' => '0', 'push_auto_news' => '1', 'push_auto_events' => '1'])->assertRedirect();
    expect(setting('push_auto_notices'))->toBe('0')->and(setting('push_auto_news'))->toBe('1');
});

it('keeps editors out and hides the page when push is off', function () {
    $this->actingAs(editor())->get(route('admin.push.index'))->assertForbidden();

    app(ModuleManager::class)->override($this->school, 'push', false);
    $this->actingAs(schoolAdmin())->get(route('admin.push.index'))->assertNotFound();
});

it('tells the app which topics to subscribe to', function () {
    $id = $this->school->id;

    $this->getJson('/api/v1/school')
        ->assertJsonPath('data.push.topics.notices', "school-{$id}-notices")
        ->assertJsonPath('data.push.topics.announcements', "school-{$id}-announcements");

    app(ModuleManager::class)->override($this->school, 'push', false);
    $this->getJson('/api/v1/school')->assertJsonPath('data.push', null);
});
