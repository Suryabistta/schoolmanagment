<?php

use App\Models\Guardian;
use App\Models\PushMessage;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
});

it('sends an announcement with a link and an image to everyone', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.push.store'), [
        'title' => 'Science fair',
        'body' => 'Register your project by Friday.',
        'link_url' => 'https://forms.example.com/fair',
        'image' => UploadedFile::fake()->image('fair.jpg', 800, 400),
    ])->assertRedirect(route('admin.push.index'))->assertSessionHas('success', 'Queued for everyone with the app — it goes out in a moment.');

    $message = PushMessage::sole();
    expect($message->link_url)->toBe('https://forms.example.com/fair')
        ->and($message->image)->not->toBeNull()
        ->and($this->fcm->sent)->toHaveCount(1)
        ->and($this->fcm->sent[0]['topic'])->toBe(PushService::topic($this->school, 'announcements'))
        ->and($this->fcm->sent[0]['data']['url'])->toBe('https://forms.example.com/fair')
        ->and($this->fcm->sent[0]['image'])->toBe($message->imageUrl());
    Storage::disk('public')->assertExists($message->image);
});

it('sends a class announcement only to that class\'s section topics', function () {
    $this->actingAs(schoolAdmin())->post(route('admin.push.store'), [
        'title' => 'Grade 5 picnic', 'body' => 'Bring lunch.', 'audience' => 'class:'.$this->s['g5']->id,
    ])->assertSessionHas('success', 'Queued for parents of Grade 5 — it goes out in a moment.');

    expect(collect($this->fcm->sent)->pluck('topic')->sort()->values()->all())
        ->toBe(collect([PushService::sectionTopic($this->s['g5a']), PushService::sectionTopic($this->s['g5b'])])->sort()->values()->all());
});

it('rejects unsafe links and another school\'s class', function () {
    $admin = schoolAdmin();
    $this->actingAs($admin)->post(route('admin.push.store'), ['title' => 'T', 'body' => 'B', 'link_url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('link_url');

    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    $foreign = schoolStructure()['g5a'];
    $this->actAsSchool($this->school);
    $this->actingAs($admin)->post(route('admin.push.store'), ['title' => 'T', 'body' => 'B', 'audience' => 'section:'.$foreign->id])->assertNotFound();
    expect($this->fcm->sent)->toBe([]);
});

it('shows class messages in the inbox of that class\'s parents only', function () {
    $sender = schoolAdmin();
    app(PushService::class)->queueAnnouncement('For everyone', 'Hello', $sender);
    app(PushService::class)->queueAnnouncement('Only 5A', 'Hello 5A', $sender, section: $this->s['g5a']);

    expect(collect($this->getJson('/api/v1/notifications')->assertOk()->json('data'))->pluck('title')->all())->toBe(['For everyone']);

    $child = makeStudent('Sita', $this->s['g5a'], $this->s['year']);
    $guardian = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
    $child->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $child->school_id]);
    Sanctum::actingAs($guardian, ['portal']);

    expect(collect($this->getJson('/api/v1/portal/notifications')->assertOk()->json('data'))->pluck('title')->all())
        ->toContain('For everyone', 'Only 5A')
        ->and($this->getJson('/api/v1/me')->json('data.children.0.section_push_topic'))->toBe(PushService::sectionTopic($this->s['g5a']));
});
