<?php

use App\Enums\SchoolStatus;
use App\Jobs\SendQueuedSms;
use App\Models\SmsLog;
use App\Services\Sms\MockSmsDriver;
use App\Services\Sms\SmsService;
use App\Services\Sms\SmsSettings;
use App\Tenancy\CurrentSchool;
use App\Tenancy\SchoolScope;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    MockSmsDriver::flush();
});

function queuedSms(string $phone = '9841234567'): SmsLog
{
    return app(SmsService::class)->queue($phone, 'School is closed tomorrow.', 'announcement', batchId: 'batch-1');
}

it('sends only its own school\'s queued messages when run by the worker', function () {
    $mine = queuedSms('9841234567');
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, fn () => queuedSms('9812345678'));

    $leftCurrent = runAsWorker(new SendQueuedSms($this->school->id, [$mine->id, $theirs->id]));

    expect($leftCurrent)->toBeNull()
        ->and(MockSmsDriver::$sentMessages)->toBe([['phone' => '9841234567', 'message' => 'School is closed tomorrow.']])
        ->and(SmsLog::withoutGlobalScope(SchoolScope::class)->orderBy('id')->pluck('status')->all())->toBe(['sent', 'queued']);
});

it('sends nothing once the school has been closed after the messages were queued', function () {
    $queued = queuedSms();
    $this->school->forceFill(['status' => SchoolStatus::Closed, 'closed_at' => now(), 'purge_after' => now()->addDays(30)])->save();

    runAsWorker(new SendQueuedSms($this->school->id, [$queued->id]));

    expect(MockSmsDriver::$sentMessages)->toBe([])
        ->and($queued->fresh()->status)->toBe('queued');
});

it('hands the rest to a follow-up job when the gateway is slow', function () {
    app(SmsSettings::class)->save(['sms_gateway' => 'sparrow', 'sparrow_token' => 'sparrow-secret']);
    Http::preventStrayRequests();
    Http::fake(['https://api.sparrowsms.com/v2/sms/' => function () {
        $this->travel(30)->seconds(); // each message takes 30 s

        return Http::response(['response_code' => 200, 'response' => 'Queued']);
    }]);
    $logs = collect(['9841000001', '9841000002', '9841000003'])->map(fn (string $phone) => queuedSms($phone));
    Queue::fake([SendQueuedSms::class]);

    runAsWorker(new SendQueuedSms($this->school->id, $logs->pluck('id')->all()));

    expect(SmsLog::orderBy('id')->pluck('status')->all())->toBe(['sent', 'sent', 'queued']);
    Queue::assertPushed(SendQueuedSms::class, fn (SendQueuedSms $job) => $job->schoolId === $this->school->id && $job->smsLogIds === [$logs[2]->id]);
});

it('does not resend a message an earlier attempt stopped in the middle of', function () {
    $log = queuedSms();
    $log->update(['status' => 'sending']);

    runAsWorker(new SendQueuedSms($this->school->id, [$log->id]));

    expect(MockSmsDriver::$sentMessages)->toBe([])
        ->and($log->fresh())
        ->status->toBe('failed')
        ->error_message->toBe('Sending was interrupted, so delivery is unknown.');
});

it('marks its messages failed when the job gives up', function () {
    $log = queuedSms();

    (new SendQueuedSms($this->school->id, [$log->id]))->failed(new RuntimeException('Database went away'));

    expect($log->fresh())
        ->status->toBe('failed')
        ->error_message->toBe('Could not be sent: the background job failed.');
});

it('reports "no gateway" instead of sent in production, without logging the number or text', function () {
    app()->detectEnvironment(fn () => 'production');
    $log = queuedSms();
    Log::spy();

    runAsWorker(new SendQueuedSms($this->school->id, [$log->id]));

    expect(MockSmsDriver::$sentMessages)->toBe([])
        ->and($log->fresh())
        ->status->toBe('skipped')
        ->error_message->toBe('No SMS gateway is configured, so this message was not sent.');
    Log::shouldNotHaveReceived('info');
});
