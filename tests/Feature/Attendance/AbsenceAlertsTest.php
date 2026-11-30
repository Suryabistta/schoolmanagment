<?php

use App\Jobs\SendAbsenceAlerts;
use App\Models\Guardian;
use App\Models\SmsLog;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->travelTo('2026-11-26 10:00'); // a Thursday: a school day in the 2083 year from schoolStructure()
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year']);
    $this->asha->guardians()->attach(Guardian::create(['name' => 'Sunita', 'phone' => '9841234567']), ['is_primary' => true, 'relation' => 'mother', 'school_id' => $this->school->id]);
    app(SettingsService::class)->set(['sms_absence_enabled' => '1']);
});

it('queues the alerts after the register is saved instead of sending them during the request', function () {
    Queue::fake([SendAbsenceAlerts::class]);
    $enrollment = $this->asha->currentEnrollment;

    $this->actingAs(schoolAdmin())
        ->put(route('admin.attendance.sections.update', [$this->s['g5a'], 'date' => today()->toDateString()]), [
            'attendance' => [$enrollment->id => ['status' => 'absent']],
        ])->assertRedirect();

    Queue::assertPushed(SendAbsenceAlerts::class, fn (SendAbsenceAlerts $job) => $job->schoolId === $this->school->id
        && $job->enrollmentIds === [$enrollment->id]
        && $job->date === today()->toDateString());
    expect($this->fcm->sent)->toBe([])
        ->and(SmsLog::count())->toBe(0);
});

it('alerts only its own school\'s families when run by the worker', function () {
    $other = $this->makeSchool('other');
    $theirs = app(CurrentSchool::class)->run($other, function () {
        $s = schoolStructure();

        return makeStudent('Bina', $s['g5a'], $s['year'])->currentEnrollment;
    });

    $leftCurrent = runAsWorker(new SendAbsenceAlerts($this->school->id, [$this->asha->currentEnrollment->id, $theirs->id], today()->toDateString()));

    expect($leftCurrent)->toBeNull()
        ->and(collect($this->fcm->sent)->pluck('topic')->all())->toBe([PushService::studentTopic($this->asha)])
        ->and(SmsLog::sole())
        ->recipient_phone->toBe('9841234567')
        ->purpose->toBe('absence_alert')
        ->status->toBe('sent');
});

it('sends nothing when the job only runs after midnight', function () {
    runAsWorker(new SendAbsenceAlerts($this->school->id, [$this->asha->currentEnrollment->id], today()->subDay()->toDateString()));

    expect($this->fcm->sent)->toBe([])
        ->and(SmsLog::count())->toBe(0);
});

it('alerts a family only once a day, even when the job runs again', function () {
    $job = new SendAbsenceAlerts($this->school->id, [$this->asha->currentEnrollment->id], today()->toDateString());

    runAsWorker($job);
    runAsWorker($job);

    expect($this->fcm->sent)->toHaveCount(1)
        ->and(SmsLog::count())->toBe(1);
});
