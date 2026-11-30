<?php

use App\Jobs\SendQueuedSms;
use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\SmsLog;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Queue::fake([SendQueuedSms::class]);
    app(ModuleManager::class)->override($this->school, 'messaging', true);
    $this->s = schoolStructure();
    $this->admin = schoolAdmin(['name' => 'Head Teacher']);
});

/** A student in the section whose primary guardian has the given phone. */
function appSmsGuardianIn(Section $section, string $phone): void
{
    $student = makeStudent('Child'.$phone, $section, test()->s['year']);
    $student->guardians()->attach(Guardian::create(['name' => 'Guardian '.$phone, 'phone' => $phone]), ['is_primary' => true, 'relation' => 'mother', 'school_id' => $student->school_id]);
}

/** A teacher who is the class teacher of the given sections. */
function appSmsClassTeacherOf(Section ...$sections): User
{
    $user = teacher(['name' => 'Gita Miss']);
    $staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $user->id, 'status' => 'active']);
    foreach ($sections as $section) {
        $section->update(['class_teacher_id' => $staff->id]);
    }

    return $user;
}

it('shows a school admin every group with the numbers it reaches after removing repeats', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    appSmsGuardianIn($this->s['g5a'], '+977 984-1111111'); // the same mother of two children
    appSmsGuardianIn($this->s['g5b'], '9842222222');
    appSmsGuardianIn($this->s['g6a'], '014412345'); // a landline: SMS cannot reach it
    StaffMember::create(['name' => 'Ram Sir', 'phone' => '9843333333', 'status' => 'active']);
    Sanctum::actingAs($this->admin, ['portal']);

    $data = $this->getJson('/api/v1/portal/sms/options')->assertOk()->json('data');

    expect($data['full_access'])->toBeTrue()
        ->and($data['targets'])->toBe([
            ['value' => 'all_guardians', 'recipients' => 2],
            ['value' => 'class', 'recipients' => null],
            ['value' => 'sections', 'recipients' => null],
            ['value' => 'all_staff', 'recipients' => 1],
        ])
        ->and($data['classes'][0])->toMatchArray(['id' => $this->s['g5']->id, 'name' => 'Grade 5', 'recipients' => 2])
        ->and(collect($data['classes'][0]['sections'])->map(fn (array $s) => [$s['label'], $s['recipients']])->all())->toBe([['Grade 5 – A', 1], ['Grade 5 – B', 1]])
        ->and($data['classes'][1]['recipients'])->toBe(0)
        ->and($data['gateway_ready'])->toBeTrue()
        ->and($data['allowance'])->toBe(['left' => 5000, 'limit' => 5000])
        ->and($data['parts'])->toMatchArray(['gsm7_single' => 160, 'unicode_single' => 70, 'unicode_part' => 67]);
});

it('shows a class teacher only their own sections, with their own daily allowance', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    Sanctum::actingAs(appSmsClassTeacherOf($this->s['g5a']), ['portal']);

    $data = $this->getJson('/api/v1/portal/sms/options')->assertOk()->json('data');

    expect($data['full_access'])->toBeFalse()
        ->and($data['targets'])->toBe([['value' => 'sections', 'recipients' => null]])
        ->and($data['classes'])->toHaveCount(1)
        ->and($data['classes'][0]['recipients'])->toBeNull()
        ->and($data['classes'][0]['sections'])->toBe([['id' => $this->s['g5a']->id, 'name' => 'A', 'label' => 'Grade 5 – A', 'recipients' => 1]])
        ->and($data['allowance'])->toBe(['left' => 300, 'limit' => 300]);
});

it('keeps SMS away from staff who may not send it', function ($account) {
    Sanctum::actingAs($account, ['portal']);

    $this->getJson('/api/v1/portal/sms/options')->assertForbidden();
    $this->postJson('/api/v1/portal/sms', ['target' => 'all_guardians', 'message' => 'Hi', 'expected_recipients' => 0, 'expected_credits' => 0])->assertForbidden();
    expect(SmsLog::count())->toBe(0);
})->with([
    'subject teacher' => fn () => teacher(),
    'accountant' => fn () => accountant(),
    'content editor' => fn () => editor(),
    'parent' => fn () => Guardian::create(['name' => 'Ram', 'phone' => '9802222222']),
]);

it('answers 404 when the school does not use SMS', function () {
    app(ModuleManager::class)->override($this->school, 'messaging', false);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->getJson('/api/v1/portal/sms/options')->assertNotFound();
});

it('estimates a Nepali message in 70-character parts without queueing anything', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    appSmsGuardianIn($this->s['g5b'], '9842222222');
    Sanctum::actingAs($this->admin, ['portal']);

    $this->postJson('/api/v1/portal/sms/estimate', [
        'target' => 'sections', 'section_ids' => [$this->s['g5a']->id, $this->s['g5b']->id], 'message' => str_repeat('क', 71),
    ])->assertOk()
        ->assertJsonPath('data.recipients', 2)
        ->assertJsonPath('data.encoding', 'unicode')
        ->assertJsonPath('data.segments', 2)
        ->assertJsonPath('data.credits', 4)
        ->assertJsonPath('data.can_send', true);

    expect(SmsLog::count())->toBe(0);
    Queue::assertNothingPushed();
});

it('queues the broadcast for the worker and audits it as the web does', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    appSmsGuardianIn($this->s['g5b'], '9842222222');
    Sanctum::actingAs($this->admin, ['portal']);

    $result = $this->postJson('/api/v1/portal/sms', [
        'target' => 'class', 'class_id' => $this->s['g5']->id, 'message' => "Picnic on Friday.\r\nBring lunch.", 'purpose' => 'announcement',
        'expected_recipients' => 2, 'expected_credits' => 2,
    ])->assertCreated()->assertJsonPath('data.queued', 2)->assertJsonPath('data.credits', 2)->json('data');

    expect(SmsLog::where('status', 'queued')->where('batch_id', $result['batch_id'])->where('sent_by', $this->admin->id)->count())->toBe(2)
        ->and(SmsLog::first()->message)->toBe("Picnic on Friday.\nBring lunch.")
        ->and(AuditLog::where('action', 'sms.broadcast_queued')->sole()->changes)->toBe([
            'batch_id' => $result['batch_id'], 'target' => 'class', 'class_id' => $this->s['g5']->id, 'section_ids' => null,
            'queued' => 2, 'segments' => 1, 'credits' => 2,
        ]);
    Queue::assertPushed(SendQueuedSms::class);
});

it('sends nothing when the recipients changed after the estimate', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    appSmsGuardianIn($this->s['g5b'], '9842222222');
    Sanctum::actingAs($this->admin, ['portal']);

    $this->postJson('/api/v1/portal/sms', ['target' => 'all_guardians', 'message' => 'Hello', 'expected_recipients' => 1, 'expected_credits' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['target' => 'The recipients changed after you reviewed them: it is now 2 SMS using 2 credits. Review the message again before sending.']);
    $this->postJson('/api/v1/portal/sms', ['target' => 'all_guardians', 'message' => 'Hello'])
        ->assertUnprocessable()->assertJsonValidationErrors(['expected_recipients', 'expected_credits']);

    expect(SmsLog::count())->toBe(0);
});

it('keeps a class teacher to the guardians of their own sections', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    appSmsGuardianIn($this->s['g5b'], '9842222222');
    Sanctum::actingAs(appSmsClassTeacherOf($this->s['g5a']), ['portal']);

    $this->postJson('/api/v1/portal/sms/estimate', ['target' => 'sections', 'section_ids' => [$this->s['g5b']->id], 'message' => 'Hi'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['section_ids.0' => 'You can only message the guardians of sections where you are the class teacher.']);
    $this->postJson('/api/v1/portal/sms/estimate', ['target' => 'all_guardians', 'message' => 'Hi'])
        ->assertUnprocessable()->assertJsonValidationErrors('target');
    $this->postJson('/api/v1/portal/sms', ['target' => 'sections', 'section_ids' => [$this->s['g5a']->id], 'message' => 'Hi', 'expected_recipients' => 1, 'expected_credits' => 1])
        ->assertCreated();

    expect(SmsLog::pluck('recipient_phone')->all())->toBe(['9841111111']);
});

it('refuses another school\'s section and a group without mobile numbers', function () {
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('everest'), fn () => schoolStructure()['g5a']);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->postJson('/api/v1/portal/sms/estimate', ['target' => 'sections', 'section_ids' => [$foreign->id], 'message' => 'Hi'])
        ->assertUnprocessable()->assertJsonValidationErrors('section_ids.0');
    $this->postJson('/api/v1/portal/sms/estimate', ['target' => 'class', 'class_id' => $this->s['g6']->id, 'message' => 'Hi'])
        ->assertUnprocessable()->assertJsonValidationErrors(['target' => 'No valid mobile numbers found for the selected recipient group.']);
});

it('lists the school\'s broadcasts for admins and only their own for a class teacher', function () {
    appSmsGuardianIn($this->s['g5a'], '9841111111');
    appSmsGuardianIn($this->s['g5a'], '014412345'); // logged as an invalid number
    $teacher = appSmsClassTeacherOf($this->s['g5a']);
    Sanctum::actingAs($this->admin, ['portal']);
    $this->postJson('/api/v1/portal/sms', ['target' => 'all_guardians', 'message' => 'School closed tomorrow.', 'expected_recipients' => 1, 'expected_credits' => 1])->assertCreated();
    Sanctum::actingAs($teacher, ['portal']);
    $this->postJson('/api/v1/portal/sms', ['target' => 'sections', 'section_ids' => [$this->s['g5a']->id], 'message' => 'PTM on Friday.', 'expected_recipients' => 1, 'expected_credits' => 1])->assertCreated();

    expect(collect($this->getJson('/api/v1/portal/sms/history')->assertOk()->json('data.batches'))->pluck('message')->all())->toBe(['PTM on Friday.']);

    Sanctum::actingAs($this->admin, ['portal']);
    $batches = $this->getJson('/api/v1/portal/sms/history')->assertOk()->json('data.batches');
    expect(collect($batches)->pluck('message')->all())->toBe(['PTM on Friday.', 'School closed tomorrow.'])
        ->and($batches[1])->toMatchArray(['sent_by' => 'Head Teacher', 'purpose' => 'announcement', 'recipients' => 1, 'pending' => 1, 'sent' => 0, 'failed' => 0, 'invalid' => 1, 'credits' => 1]);
});

it('tells the app who may send SMS', function (string $who, bool $expected) {
    $account = match ($who) {
        'school admin' => $this->admin,
        'class teacher' => appSmsClassTeacherOf($this->s['g5a']),
        'subject teacher' => teacher(),
        'accountant' => accountant(),
        'content editor' => editor(),
    };
    Sanctum::actingAs($account, ['portal']);

    $this->getJson('/api/v1/portal/overview')->assertOk()->assertJsonPath('data.can_send_sms', $expected);
})->with([
    ['school admin', true],
    ['class teacher', true],
    ['subject teacher', false],
    ['accountant', false],
    ['content editor', false],
]);

it('offers no SMS while the school does not use it', function () {
    app(ModuleManager::class)->override($this->school, 'messaging', false);
    Sanctum::actingAs($this->admin, ['portal']);

    $this->getJson('/api/v1/portal/overview')->assertOk()->assertJsonPath('data.can_send_sms', false);
});
