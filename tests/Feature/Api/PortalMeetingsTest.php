<?php

use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\ParentMeeting;
use App\Models\ParentMeetingBooking;
use App\Models\PushMessage;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

/** A parent of the given students (not signed in). */
function meetingParent(string $name, Student ...$students): Guardian
{
    $guardian = Guardian::create(['name' => $name, 'phone' => '98'.random_int(10000000, 99999999)]);
    foreach ($students as $student) {
        $student->guardians()->attach($guardian->id, ['relation' => 'mother', 'is_primary' => true, 'school_id' => $student->school_id]);
    }

    return $guardian;
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00'); // a Monday
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->gita = makeStudent('Gita', $this->s['g5a'], $this->s['year'], 2);
    $this->hari = makeStudent('Hari', $this->s['g6a'], $this->s['year'], 1, ['gender' => 'male']);
    $this->sitaMother = meetingParent('Durga Testkumar', $this->sita);
    $this->gitaFather = meetingParent('Ram Testkumar', $this->gita);
    $this->hariMother = meetingParent('Laxmi Testkumar', $this->hari);

    $this->teacher = teacher(['name' => 'Kamala Karki']);
    $staff = StaffMember::create(['name' => 'Kamala Karki', 'user_id' => $this->teacher->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);

    // Wednesday 25 Nov, 10:00–12:00 in 10-minute slots, for Grade 5 – A.
    $this->meeting = ParentMeeting::factory()->create(['teacher_id' => $this->teacher->id, 'location' => 'Room 5']);
    $this->meeting->sections()->attach($this->s['g5a']->id, ['school_id' => $this->school->id]);
    $this->book = fn (Guardian $guardian, Student $student, string $slot) => ParentMeetingBooking::create([
        'parent_meeting_id' => $this->meeting->id, 'student_id' => $student->id, 'guardian_id' => $guardian->id,
        'slot_at' => Carbon::parse('2026-11-25 '.$slot),
    ]);
});

afterEach(fn () => Carbon::setTestNow());

/** A valid new-meeting form for Grade 5 – A next Monday. */
function meetingForm(array $overrides = []): array
{
    return ['date' => '2026-11-30', 'start' => '13:00', 'end' => '15:00', 'slot_minutes' => 15, 'location' => 'Library', 'sections' => [test()->s['g5a']->id], ...$overrides];
}

it('lets a teacher open a meeting for their own section and tells its parents', function () {
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->postJson('/api/v1/portal/meetings', meetingForm())
        ->assertCreated()
        ->assertJsonPath('data.teacher', 'Kamala Karki')
        ->assertJsonPath('data.starts_at', '13:00')
        ->assertJsonPath('data.total_slots', 8)
        ->assertJsonPath('data.sections', ['Grade 5 – A']);

    $meeting = ParentMeeting::latest('id')->first();
    expect($meeting->teacher_id)->toBe($this->teacher->id)
        ->and($meeting->sections->pluck('id')->all())->toBe([$this->s['g5a']->id])
        ->and(AuditLog::where('action', 'parent_meeting.created')->where('auditable_id', $meeting->id)->exists())->toBeTrue()
        ->and(PushMessage::sole()->section_id)->toBe($this->s['g5a']->id)
        ->and(collect($this->fcm->sent)->pluck('topic')->all())->toBe([PushService::sectionTopic($this->s['g5a'])]);
});

it('forbids a teacher from opening a meeting for another class', function () {
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->postJson('/api/v1/portal/meetings', meetingForm(['sections' => [$this->s['g6a']->id]]))->assertForbidden();
    expect(ParentMeeting::count())->toBe(1);
});

it('lets an admin open a meeting for a teacher they choose', function () {
    Sanctum::actingAs(schoolAdmin(), ['portal']);

    $this->postJson('/api/v1/portal/meetings', meetingForm(['sections' => [$this->s['g6a']->id]]))
        ->assertUnprocessable()->assertJsonValidationErrors(['teacher' => 'The teacher field is required.']);
    $this->postJson('/api/v1/portal/meetings', meetingForm(['teacher' => $this->teacher->id, 'sections' => [$this->s['g6a']->id, $this->s['g6b']->id]]))
        ->assertCreated()->assertJsonPath('data.teacher', 'Kamala Karki')->assertJsonPath('data.sections', ['Grade 6 – A', 'Grade 6 – B']);
});

it('refuses meeting times that do not work', function (array $overrides, string $field, string $message) {
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->postJson('/api/v1/portal/meetings', meetingForm($overrides))
        ->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
})->with([
    'ends before it starts' => [['start' => '15:00', 'end' => '13:00'], 'end', 'The end field must be a date after start.'],
    'in the past' => [['date' => '2026-11-22'], 'date', 'The date field must be a date after or equal to today.'],
    'shorter than a slot' => [['start' => '13:00', 'end' => '13:10'], 'end', 'The meeting is shorter than one slot.'],
    'too many slots' => [['start' => '06:00', 'end' => '18:00', 'slot_minutes' => 5], 'end', 'That is more than 96 slots. Use longer slots or a shorter day.'],
    'clashes with their meeting' => [['date' => '2026-11-25', 'start' => '11:00', 'end' => '13:00'], 'start', 'Kamala Karki already has a meeting at that time.'],
]);

it('refuses another school\'s section', function () {
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('everest'), fn () => schoolStructure()['g5a']);
    Sanctum::actingAs(schoolAdmin(), ['portal']);

    $this->postJson('/api/v1/portal/meetings', meetingForm(['teacher' => $this->teacher->id, 'sections' => [$foreign->id]]))
        ->assertUnprocessable()->assertJsonValidationErrors(['sections' => 'Choose sections from the list.']);
});

it('keeps meetings away from accountants and students', function ($account) {
    Sanctum::actingAs($account, ['portal']);

    $this->getJson('/api/v1/portal/meetings')->assertForbidden();
    $this->postJson('/api/v1/portal/meetings', meetingForm())->assertForbidden();
})->with([
    'accountant' => fn () => accountant(),
    'student' => fn () => $this->sita,
]);

it('shows parents the meetings for their children\'s sections only', function () {
    Sanctum::actingAs($this->sitaMother, ['portal']);
    $this->getJson('/api/v1/portal/meetings')->assertOk()
        ->assertJsonPath('data.meetings.0.id', $this->meeting->id)
        ->assertJsonPath('data.meetings.0.free_slots', 12)
        ->assertJsonPath('data.meetings.0.children.0.name', 'Sita Testkumar')
        ->assertJsonPath('data.meetings.0.children.0.booking', null);
    $this->getJson('/api/v1/portal/meetings/'.$this->meeting->id)->assertOk()->assertJsonCount(12, 'data.slots');

    Sanctum::actingAs($this->hariMother, ['portal']);
    $this->getJson('/api/v1/portal/meetings')->assertOk()->assertJsonCount(0, 'data.meetings');
    $this->getJson('/api/v1/portal/meetings/'.$this->meeting->id)->assertForbidden();
});

it('books a slot for a child and shows it as taken, without saying by whom', function () {
    Sanctum::actingAs($this->sitaMother, ['portal']);
    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->sita->id, 'slot' => '10:20'])
        ->assertCreated()->assertJsonPath('data.time', '10:20')->assertJsonPath('data.ends', '10:30')->assertJsonPath('data.can_cancel', true);

    expect(ParentMeetingBooking::sole())->guardian_id->toBe($this->sitaMother->id)->student_id->toBe($this->sita->id);

    Sanctum::actingAs($this->gitaFather, ['portal']);
    $slot = collect($this->getJson('/api/v1/portal/meetings/'.$this->meeting->id)->json('data.slots'))->firstWhere('time', '10:20');
    expect($slot)->toBe(['time' => '10:20', 'ends' => '10:30', 'free' => false, 'past' => false, 'mine' => null]);
});

it('refuses a slot another family has just booked', function () {
    ($this->book)($this->gitaFather, $this->gita, '10:20');
    Sanctum::actingAs($this->sitaMother, ['portal']);

    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->sita->id, 'slot' => '10:20'])
        ->assertUnprocessable()->assertJsonValidationErrors(['slot' => 'Someone has just booked that time. Please choose another.']);
    expect(ParentMeetingBooking::count())->toBe(1);
});

it('gives each child one slot per meeting', function () {
    ($this->book)($this->sitaMother, $this->sita, '10:00');
    Sanctum::actingAs($this->sitaMother, ['portal']);

    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->sita->id, 'slot' => '10:40'])
        ->assertUnprocessable()->assertJsonValidationErrors(['slot' => 'Sita already has a time at this meeting. Cancel it first to choose another.']);
});

it('refuses a time that is not one of the meeting\'s slots or has passed', function () {
    Sanctum::actingAs($this->sitaMother, ['portal']);

    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->sita->id, 'slot' => '10:05'])
        ->assertUnprocessable()->assertJsonValidationErrors(['slot' => 'Choose one of the meeting\'s times.']);

    Carbon::setTestNow('2026-11-25 10:30:00');
    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->sita->id, 'slot' => '10:20'])
        ->assertUnprocessable()->assertJsonValidationErrors(['slot' => 'That time has passed. Choose a later one.']);
});

it('forbids booking for someone else\'s child or a child outside the meeting\'s sections', function () {
    Sanctum::actingAs($this->sitaMother, ['portal']);
    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->gita->id, 'slot' => '10:20'])->assertForbidden();

    Sanctum::actingAs($this->hariMother, ['portal']);
    $this->postJson("/api/v1/portal/meetings/{$this->meeting->id}/book", ['student' => $this->hari->id, 'slot' => '10:20'])
        ->assertForbidden()->assertJsonPath('message', 'This meeting is not for Hari\'s class.');
    expect(ParentMeetingBooking::count())->toBe(0);
});

it('lets parents cancel until two hours before their time, and frees the slot', function () {
    $booking = ($this->book)($this->sitaMother, $this->sita, '11:50');
    Sanctum::actingAs($this->sitaMother, ['portal']);

    Carbon::setTestNow('2026-11-25 09:51:00'); // 1 h 59 min before 11:50
    $this->postJson("/api/v1/portal/meetings/bookings/{$booking->id}/cancel")
        ->assertUnprocessable()->assertJsonValidationErrors(['booking' => 'Bookings can be cancelled until 2 hours before the time. Please message the teacher instead.']);

    Carbon::setTestNow('2026-11-25 09:49:00');
    $this->postJson("/api/v1/portal/meetings/bookings/{$booking->id}/cancel")->assertOk()->assertJsonPath('data.cancelled', true);
    expect(ParentMeetingBooking::count())->toBe(0);
});

it('forbids cancelling another family\'s booking', function () {
    $booking = ($this->book)($this->gitaFather, $this->gita, '10:00');
    Sanctum::actingAs($this->sitaMother, ['portal']);

    $this->postJson("/api/v1/portal/meetings/bookings/{$booking->id}/cancel")->assertForbidden();
    expect(ParentMeetingBooking::count())->toBe(1);
});

it('shows the teacher who booked, without parents\' phone numbers', function () {
    ($this->book)($this->sitaMother, $this->sita, '10:10');
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/meetings')->assertOk()->assertJsonPath('data.meetings.0.booked', 1);
    $slot = collect($this->getJson('/api/v1/portal/meetings/'.$this->meeting->id)->assertOk()->json('data.slots'))->firstWhere('time', '10:10');
    expect($slot['booking'])->toMatchArray(['student' => 'Sita Testkumar', 'class' => 'Grade 5 – A', 'roll_no' => 1, 'guardian' => 'Durga Testkumar', 'phone' => null]);

    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $slot = collect($this->getJson('/api/v1/portal/meetings/'.$this->meeting->id)->json('data.slots'))->firstWhere('time', '10:10');
    expect($slot['booking']['phone'])->toBe($this->sitaMother->phone);
});

it('forbids a teacher from seeing another teacher\'s schedule', function () {
    Sanctum::actingAs(teacher(), ['portal']);

    $this->getJson('/api/v1/portal/meetings')->assertOk()->assertJsonCount(0, 'data.meetings');
    $this->getJson('/api/v1/portal/meetings/'.$this->meeting->id)->assertForbidden();
});

it('answers 404 for another school\'s meeting', function () {
    $foreign = app(CurrentSchool::class)->run($this->makeSchool('everest'), function () {
        $meeting = ParentMeeting::factory()->create(['teacher_id' => User::factory()->create(['role' => 'teacher'])->id]);

        return $meeting;
    });
    Sanctum::actingAs(schoolAdmin(), ['portal']);

    $this->getJson('/api/v1/portal/meetings/'.$foreign->id)->assertNotFound();
});

it('reminds booked families the evening before, once', function () {
    ($this->book)($this->sitaMother, $this->sita, '10:10');
    Carbon::setTestNow('2026-11-24 17:00:00');

    $this->artisan('meetings:send-reminders')->assertSuccessful();
    $this->artisan('meetings:send-reminders')->assertSuccessful();

    expect($this->fcm->sent)->toHaveCount(1)
        ->and($this->fcm->sent[0])->toMatchArray([
            'topic' => PushService::studentTopic($this->sita),
            'title' => 'Meeting tomorrow about Sita',
            'body' => '10:10 with Kamala Karki (Room 5).',
        ]);
});
