<?php

use App\Jobs\SendQueuedSms;
use App\Models\Guardian;
use App\Models\SmsLog;
use App\Models\Student;
use App\Services\Sms\SmsSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->s = schoolStructure();
});

function attachPrimaryGuardian(Student $student, Guardian $guardian): void
{
    $student->guardians()->attach($guardian, ['is_primary' => true, 'relation' => 'mother', 'school_id' => $student->school_id]);
}

function queuedBroadcastRow(string $phone, string $batchId, string $status = 'queued'): SmsLog
{
    return SmsLog::create([
        'recipient_phone' => $phone, 'recipient_type' => 'custom', 'message' => 'Earlier notice',
        'gateway' => 'sparrow', 'status' => $status, 'purpose' => 'announcement', 'batch_id' => $batchId,
    ]);
}

it('queues one SMS per distinct number and returns without waiting for the gateway', function () {
    app(SmsSettings::class)->save(['sms_gateway' => 'sparrow', 'sparrow_token' => 'sparrow-secret']);
    $shared = Guardian::create(['name' => 'Sunita Rai', 'phone' => '9841234567']);
    attachPrimaryGuardian(makeStudent('Asha', $this->s['g5a'], $this->s['year']), $shared);
    attachPrimaryGuardian(makeStudent('Bina', $this->s['g6a'], $this->s['year']), $shared); // sibling
    attachPrimaryGuardian(makeStudent('Chandra', $this->s['g5b'], $this->s['year']), Guardian::create(['name' => 'Same phone, typed differently', 'phone' => '+977 984-1234567']));
    attachPrimaryGuardian(makeStudent('Dipa', $this->s['g5a'], $this->s['year']), Guardian::create(['name' => 'Hari Thapa', 'phone' => '9812345678']));
    Http::preventStrayRequests();
    Queue::fake([SendQueuedSms::class]);

    $response = $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
        'target' => 'all_guardians', 'purpose' => 'announcement', 'message' => 'School is closed tomorrow.',
    ]);

    $batchId = SmsLog::value('batch_id');
    $response->assertRedirect(route('admin.messaging.logs', ['batch' => $batchId]))
        ->assertSessionHas('status', 'Queued 2 messages. 2 repeated numbers will get only one copy. Each message\'s status below updates as it is sent.');
    expect(SmsLog::orderBy('recipient_phone')->get()->map->only('recipient_phone', 'status', 'batch_id')->all())->toBe([
        ['recipient_phone' => '9812345678', 'status' => 'queued', 'batch_id' => $batchId],
        ['recipient_phone' => '9841234567', 'status' => 'queued', 'batch_id' => $batchId],
    ]);
    Queue::assertPushed(SendQueuedSms::class, fn (SendQueuedSms $job) => $job->schoolId === $this->school->id
        && $job->smsLogIds === SmsLog::orderBy('id')->pluck('id')->all());
});

it('logs invalid custom numbers as failed without sending them', function () {
    Queue::fake([SendQueuedSms::class]);

    $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
        'target' => 'custom', 'purpose' => 'custom', 'message' => 'Hello', 'custom_numbers' => "9841234567\n01-5550000\n12345",
    ])->assertSessionHas('status', 'Queued 1 message. 2 invalid numbers skipped. Each message\'s status below updates as it is sent.');

    expect(SmsLog::orderBy('id')->get()->map->only('recipient_phone', 'status', 'error_message')->all())->toBe([
        ['recipient_phone' => '9841234567', 'status' => 'queued', 'error_message' => null],
        ['recipient_phone' => '01-5550000', 'status' => 'failed', 'error_message' => 'Not a valid Nepali mobile number.'],
        ['recipient_phone' => '12345', 'status' => 'failed', 'error_message' => 'Not a valid Nepali mobile number.'],
    ]);
});

it('rejects a broadcast that would pass the school\'s daily SMS limit', function () {
    config(['services.sms.daily_broadcast_limit' => 3]);
    $this->travel(-1)->days();
    queuedBroadcastRow('9800000001', 'yesterday', 'sent');
    queuedBroadcastRow('9800000002', 'yesterday', 'sent');
    $this->travelBack();
    queuedBroadcastRow('9800000003', 'today', 'sent');
    queuedBroadcastRow('9800000004', 'today', 'queued');
    queuedBroadcastRow('9800000005', 'today', 'failed'); // the gateway refused it: does not use the allowance
    Queue::fake([SendQueuedSms::class]);

    $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
        'target' => 'custom', 'purpose' => 'custom', 'message' => 'Hello', 'custom_numbers' => '9841234567, 9812345678',
    ])->assertSessionHasErrors(['message' => 'This broadcast needs 2 SMS, but only 1 of today\'s 3 broadcast SMS are left. Send to a smaller group or try again tomorrow.']);

    expect(SmsLog::count())->toBe(5);
    Queue::assertNotPushed(SendQueuedSms::class);
});

it('refuses to broadcast in production when no SMS gateway is configured, and says so on the compose page', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.messaging.compose'))
        ->assertOk()
        ->assertSee('No SMS gateway is configured, so no SMS can be sent.');

    // Outside the testing environment the CSRF check is on, so send the form's token like a browser would.
    $this->post(route('admin.messaging.send'), [
        '_token' => session()->token(), 'target' => 'custom', 'purpose' => 'custom', 'message' => 'Hello', 'custom_numbers' => '9841234567',
    ])->assertSessionHasErrors(['message' => 'No SMS gateway is configured, so nothing was sent. Add your Sparrow or Aakash SMS details under Gateway settings first.']);

    expect(SmsLog::count())->toBe(0);
});

it('shows each recipient\'s status for one broadcast', function () {
    queuedBroadcastRow('9800000001', 'batch-a', 'sent');
    queuedBroadcastRow('9800000002', 'batch-a', 'queued');
    queuedBroadcastRow('9800000003', 'batch-b', 'sent');

    $this->actingAs(schoolAdmin())->get(route('admin.messaging.logs', ['batch' => 'batch-a']))
        ->assertOk()
        ->assertSee('9800000001')
        ->assertSee('9800000002')
        ->assertDontSee('9800000003')
        ->assertSee('Still sending in the background.');
});
