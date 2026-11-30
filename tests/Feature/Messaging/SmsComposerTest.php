<?php

use App\Jobs\SendQueuedSms;
use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Section;
use App\Models\SmsLog;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->s = schoolStructure();
});

/** A student in the section whose primary guardian has the given phone. */
function smsGuardianIn(Section $section, string $phone): void
{
    $student = makeStudent('Child'.$phone, $section, test()->s['year']);
    $student->guardians()->attach(Guardian::create(['name' => 'Guardian '.$phone, 'phone' => $phone]), ['is_primary' => true, 'relation' => 'mother', 'school_id' => $student->school_id]);
}

/** A teacher who is the class teacher of the given sections. */
function smsClassTeacherOf(Section ...$sections): User
{
    $user = teacher();
    $staff = StaffMember::create(['name' => 'Class Teacher', 'user_id' => $user->id, 'status' => 'active']);
    foreach ($sections as $section) {
        $section->update(['class_teacher_id' => $staff->id]);
    }

    return $user;
}

describe('review step', function () {
    it('states the recipients after removing repeated numbers and the credits, without queueing anything', function () {
        Queue::fake([SendQueuedSms::class]);
        $nepali = str_repeat('क', 71); // Unicode: 71 characters = 2 SMS

        $this->actingAs(schoolAdmin())->post(route('admin.messaging.preview'), [
            'target' => 'custom', 'purpose' => 'custom', 'message' => $nepali,
            'custom_numbers' => "9841234567\n+977 984-1234567\n9812345678\n12345",
        ])->assertOk()
            ->assertViewHas('estimate', ['recipients' => 2, 'duplicates' => 1, 'invalid' => 1, 'encoding' => 'unicode', 'length' => 71, 'segments' => 2, 'credits' => 4])
            ->assertSee('Send to 2 numbers (4 credits)')
            ->assertSee('1 repeated number gets only one copy.')
            ->assertSee('1 invalid number will be skipped.');

        expect(SmsLog::count())->toBe(0);
        Queue::assertNothingPushed();
    });

    it('counts line breaks typed in the browser as one character', function () {
        $this->actingAs(schoolAdmin())->post(route('admin.messaging.preview'), [
            'target' => 'custom', 'purpose' => 'custom', 'message' => str_repeat('a', 79)."\r\n".str_repeat('b', 80),
            'custom_numbers' => '9841234567',
        ])->assertOk()->assertViewHas('estimate', fn (array $estimate) => $estimate['length'] === 160 && $estimate['segments'] === 1);
    });

    it('stops sending when the recipients changed after the review', function () {
        Queue::fake([SendQueuedSms::class]);

        $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
            'target' => 'custom', 'purpose' => 'custom', 'message' => 'Hello', 'custom_numbers' => '9841234567, 9812345678',
            'expected_recipients' => 1, 'expected_credits' => 1,
        ])->assertRedirect(route('admin.messaging.compose'))
            ->assertSessionHasErrors(['target' => 'The recipients changed after you reviewed them: it is now 2 SMS using 2 credits. Review the message again before sending.']);

        expect(SmsLog::count())->toBe(0);
        Queue::assertNothingPushed();
    });

    it('records the credits of a sent broadcast in the activity log', function () {
        Queue::fake([SendQueuedSms::class]);

        $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
            'target' => 'custom', 'purpose' => 'custom', 'message' => str_repeat('a', 161), 'custom_numbers' => '9841234567, 9812345678',
            'expected_recipients' => 2, 'expected_credits' => 4,
        ])->assertRedirect();

        expect(SmsLog::where('status', 'queued')->count())->toBe(2);
        expect(AuditLog::where('action', 'sms.broadcast_queued')->sole()->changes)
            ->toMatchArray(['target' => 'custom', 'queued' => 2, 'segments' => 2, 'credits' => 4]);
    });
});

describe('recipient groups', function () {
    it('reaches every section of a class', function () {
        Queue::fake([SendQueuedSms::class]);
        smsGuardianIn($this->s['g5a'], '9800000001');
        smsGuardianIn($this->s['g5b'], '9800000002');
        smsGuardianIn($this->s['g6a'], '9800000003');

        $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
            'target' => 'class', 'class_id' => $this->s['g5']->id, 'purpose' => 'announcement', 'message' => 'Grade 5 picnic on Friday.',
        ])->assertRedirect();

        expect(SmsLog::orderBy('recipient_phone')->pluck('recipient_phone')->all())->toBe(['9800000001', '9800000002']);
    });

    it('reaches several chosen sections', function () {
        Queue::fake([SendQueuedSms::class]);
        smsGuardianIn($this->s['g5a'], '9800000001');
        smsGuardianIn($this->s['g5b'], '9800000002');
        smsGuardianIn($this->s['g6b'], '9800000004');

        $this->actingAs(schoolAdmin())->post(route('admin.messaging.send'), [
            'target' => 'sections', 'section_ids' => [$this->s['g5a']->id, $this->s['g6b']->id], 'purpose' => 'announcement', 'message' => 'Science fair.',
        ])->assertRedirect();

        expect(SmsLog::orderBy('recipient_phone')->pluck('recipient_phone')->all())->toBe(['9800000001', '9800000004']);
    });

    it('rejects another school\'s section', function () {
        $other = $this->makeSchool('everest');
        $this->actAsSchool($other);
        $foreign = schoolStructure()['g5a'];
        $this->actAsSchool($this->school);

        $this->actingAs(schoolAdmin())->post(route('admin.messaging.preview'), [
            'target' => 'sections', 'section_ids' => [$foreign->id], 'purpose' => 'announcement', 'message' => 'Hello',
        ])->assertSessionHasErrors(['section_ids.0' => 'The selected section_ids.0 is invalid.']);
    });
});

describe('class teachers', function () {
    it('lets a class teacher send to the guardians of their own section, within the daily limit', function () {
        Queue::fake([SendQueuedSms::class]);
        smsGuardianIn($this->s['g5a'], '9800000001');
        smsGuardianIn($this->s['g5b'], '9800000002');
        $teacher = smsClassTeacherOf($this->s['g5a']);

        $this->actingAs($teacher)->get(route('admin.messaging.compose'))->assertOk()
            ->assertSee('Grade 5 – A')
            ->assertDontSee('Grade 5 – B')
            ->assertDontSee('All Parents / Guardians');

        $this->post(route('admin.messaging.send'), [
            'target' => 'sections', 'section_ids' => [$this->s['g5a']->id], 'purpose' => 'announcement', 'message' => 'Bring your art kit tomorrow.',
        ])->assertRedirect(route('admin.messaging.compose'))
            ->assertSessionHas('status', 'Queued 1 message. SMS credits: 1. They are sent in the background.');

        expect(SmsLog::pluck('recipient_phone')->all())->toBe(['9800000001']);
        expect(AuditLog::where('action', 'sms.broadcast_queued')->sole()->user_id)->toBe($teacher->id);
    });

    it('stops a class teacher from messaging other sections or groups', function (array $payload, string $field, string $message) {
        Queue::fake([SendQueuedSms::class]);
        smsGuardianIn($this->s['g5b'], '9800000002');
        $teacher = smsClassTeacherOf($this->s['g5a']);

        $this->actingAs($teacher)->post(route('admin.messaging.send'), [
            'purpose' => 'announcement', 'message' => 'Hello', ...$payload,
        ])->assertSessionHasErrors([$field => $message]);

        expect(SmsLog::count())->toBe(0);
    })->with([
        'another section' => [fn () => ['target' => 'sections', 'section_ids' => [test()->s['g5b']->id]], 'section_ids.0', 'You can only message the guardians of sections where you are the class teacher.'],
        'the whole school' => [fn () => ['target' => 'all_guardians'], 'target', 'The selected target is invalid.'],
        'custom numbers' => [fn () => ['target' => 'custom', 'custom_numbers' => '9841234567'], 'target', 'The selected target is invalid.'],
    ]);

    it('applies the school\'s daily SMS limit to class teachers too', function () {
        config(['services.sms.daily_broadcast_limit' => 1]);
        Queue::fake([SendQueuedSms::class]);
        smsGuardianIn($this->s['g5a'], '9800000001');
        smsGuardianIn($this->s['g5a'], '9800000002');

        $this->actingAs(smsClassTeacherOf($this->s['g5a']))->post(route('admin.messaging.send'), [
            'target' => 'sections', 'section_ids' => [$this->s['g5a']->id], 'purpose' => 'announcement', 'message' => 'Hello',
        ])->assertSessionHasErrors(['message' => 'This broadcast needs 2 SMS, but only 1 of today\'s 1 broadcast SMS are left. Send to a smaller group or try again tomorrow.']);

        expect(SmsLog::count())->toBe(0);
    });

    it('keeps the delivery log and gateway settings for school admins', function () {
        $this->actingAs(smsClassTeacherOf($this->s['g5a']))->get(route('admin.messaging.logs'))->assertForbidden();
    });

    it('holds each class teacher to their own daily limit, counting only their own broadcasts', function () {
        config(['services.sms.daily_sender_limit' => 2]);
        Queue::fake([SendQueuedSms::class]);
        smsGuardianIn($this->s['g5a'], '9800000001');
        smsGuardianIn($this->s['g5a'], '9800000002');
        smsGuardianIn($this->s['g5b'], '9800000003');
        smsGuardianIn($this->s['g5b'], '9800000004');
        $teacher = smsClassTeacherOf($this->s['g5a']);
        $colleague = smsClassTeacherOf($this->s['g5b']);
        $toOwnSection = fn (Section $section) => ['target' => 'sections', 'section_ids' => [$section->id], 'purpose' => 'announcement', 'message' => 'Bring your art kit tomorrow.'];

        $this->actingAs($colleague)->post(route('admin.messaging.send'), $toOwnSection($this->s['g5b']))->assertSessionHasNoErrors();

        $this->actingAs($teacher)->get(route('admin.messaging.compose'))
            ->assertViewHas('broadcastsLeft', 2)
            ->assertViewHas('dailyLimit', 2);
        $this->post(route('admin.messaging.send'), $toOwnSection($this->s['g5a']))->assertSessionHasNoErrors();
        $this->post(route('admin.messaging.send'), $toOwnSection($this->s['g5a']))
            ->assertSessionHasErrors(['message' => 'This broadcast needs 2 SMS, but you have only 0 of your 2 broadcast SMS left today. Send to fewer sections or try again tomorrow.']);

        expect(SmsLog::where('sent_by', $teacher->id)->count())->toBe(2)
            ->and(SmsLog::where('sent_by', $colleague->id)->count())->toBe(2);
    });

    it('limits how often one person can review or send a broadcast', function () {
        $teacher = smsClassTeacherOf($this->s['g5a']);

        foreach (range(1, 20) as $attempt) {
            $this->actingAs($teacher)->post(route('admin.messaging.preview'), [])->assertRedirect();
        }

        $this->actingAs($teacher)->post(route('admin.messaging.send'), [])->assertTooManyRequests();
        $this->actingAs(schoolAdmin())->post(route('admin.messaging.preview'), [])->assertRedirect();
    });
});

it('gives school admins only the school\'s daily limit, not a class teacher\'s', function () {
    config(['services.sms.daily_sender_limit' => 1]);
    Queue::fake([SendQueuedSms::class]);
    $admin = schoolAdmin();

    $this->actingAs($admin)->post(route('admin.messaging.send'), [
        'target' => 'custom', 'purpose' => 'custom', 'message' => 'Hello', 'custom_numbers' => '9841234567, 9812345678',
    ])->assertSessionHasNoErrors();

    expect(SmsLog::where('sent_by', $admin->id)->where('status', 'queued')->count())->toBe(2);
});

it('lets only school admins and class teachers compose SMS', function (Closure $user, bool $allowed) {
    expect(Gate::forUser($user())->allows('send-sms'))->toBe($allowed);
})->with([
    'school admin' => [fn () => schoolAdmin(), true],
    'class teacher' => [fn () => smsClassTeacherOf(test()->s['g5a']), true],
    'teacher who is not a class teacher' => [fn () => teacher(), false],
    'deactivated class teacher' => [fn () => tap(smsClassTeacherOf(test()->s['g5a']))->update(['is_active' => false]), false],
    'class teacher who has left' => [function () {
        $user = smsClassTeacherOf(test()->s['g5a']);
        StaffMember::where('user_id', $user->id)->update(['status' => 'left']);

        return $user;
    }, false],
    'accountant' => [fn () => accountant(), false],
    'content editor' => [fn () => editor(), false],
]);

it('refuses the composer to a teacher who is not a class teacher', function () {
    $this->actingAs(teacher())->get(route('admin.messaging.compose'))->assertForbidden();
});
