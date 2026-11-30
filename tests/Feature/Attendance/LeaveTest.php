<?php

use App\Models\Guardian;
use App\Models\LeaveRequest;
use App\Models\StaffMember;
use App\Models\StudentAttendance;
use App\Services\Push\FcmClient;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 09:00:00'); // Monday
    $this->fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $this->fcm);
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->guardian = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
    $this->child->guardians()->attach($this->guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->child->school_id]);

    $this->classTeacher = teacher();
    $staff = StaffMember::create(['name' => 'Class Teacher', 'user_id' => $this->classTeacher->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
});

afterEach(fn () => Carbon::setTestNow());

it('lets a parent request leave and the class teacher approve it, marking the register', function () {
    Sanctum::actingAs($this->guardian, ['portal']);
    $id = $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-11-26', 'to_date' => '2026-11-28', 'reason' => 'Family wedding in Pokhara'])
        ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');

    // Another teacher (not the class teacher) cannot decide it.
    $other = teacher();
    StaffMember::create(['name' => 'Other', 'user_id' => $other->id, 'status' => 'active']);
    Sanctum::actingAs($other, ['portal']);
    $this->postJson("/api/v1/portal/leave/{$id}/decision", ['decision' => 'approve'])->assertForbidden();

    Sanctum::actingAs($this->classTeacher, ['portal']);
    $this->getJson('/api/v1/portal/leave')->assertOk()->assertJsonPath('data.to_review.0.id', $id);
    $this->postJson("/api/v1/portal/leave/{$id}/decision", ['decision' => 'approve', 'note' => 'Enjoy'])
        ->assertOk()->assertJsonPath('data.status', 'approved');

    // Thursday and Friday marked "leave"; Saturday is a day off and stays empty.
    $statuses = StudentAttendance::where('enrollment_id', $this->child->currentEnrollment->id)->orderBy('date')->get()
        ->mapWithKeys(fn ($a) => [$a->date->toDateString() => $a->status->value])->all();
    expect($statuses)->toBe(['2026-11-26' => 'leave', '2026-11-27' => 'leave'])
        ->and(collect($this->fcm->sent)->last()['title'])->toBe('Leave approved for Sita'); // after the class teacher's "new leave request" alert
});

it('refuses overlapping, too long or other people\'s leave', function () {
    Sanctum::actingAs($this->guardian, ['portal']);
    $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-11-26', 'to_date' => '2026-11-27', 'reason' => 'x'])->assertCreated();
    $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-11-27', 'to_date' => '2026-11-28', 'reason' => 'x'])->assertJsonValidationErrors('from_date');
    $this->postJson('/api/v1/portal/leave', ['from_date' => '2026-12-01', 'to_date' => '2027-01-15', 'reason' => 'x'])->assertJsonValidationErrors('from_date');

    $stranger = makeStudent('Mina', $this->s['g5b'], $this->s['year'], 1);
    $this->postJson('/api/v1/portal/leave?student='.$stranger->id, ['from_date' => '2026-11-26', 'to_date' => '2026-11-26', 'reason' => 'x'])->assertForbidden();
});

it('lets staff request leave that only an admin (not themselves) decides, and cancel it while pending', function () {
    $this->actingAs($this->classTeacher)->post(route('admin.attendance.leave.store'), [
        'from_date' => '2026-12-01', 'to_date' => '2026-12-02', 'reason' => 'Medical check-up',
    ])->assertRedirect()->assertSessionHas('success');
    $leave = LeaveRequest::sole();
    expect($leave->type)->toBe('staff');

    $this->actingAs($this->classTeacher)->post(route('admin.attendance.leave.decide', $leave), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($this->classTeacher)->get(route('admin.attendance.leave.index'))->assertOk()->assertSee('Medical check-up');

    $this->actingAs(schoolAdmin())->post(route('admin.attendance.leave.decide', $leave), ['decision' => 'reject', 'note' => 'Exam week'])->assertRedirect();
    expect($leave->fresh()->status)->toBe('rejected');
    $this->actingAs($this->classTeacher)->post(route('admin.attendance.leave.cancel', $leave))->assertStatus(422); // already decided
});

it('stops leave requests from the app when the school switches them off, while waiting ones can still be decided', function () {
    $waiting = LeaveRequest::create(['type' => LeaveRequest::TYPE_STUDENT, 'student_id' => $this->child->id, 'from_date' => '2026-11-26', 'to_date' => '2026-11-26', 'reason' => 'Fever', 'status' => 'pending']);
    app(SettingsService::class)->set(['feature_leave' => '0']);
    $request = ['from_date' => '2026-11-30', 'to_date' => '2026-11-30', 'reason' => 'Wedding'];

    Sanctum::actingAs($this->guardian, ['portal']);
    $this->postJson('/api/v1/portal/leave', $request)->assertNotFound()->assertJsonPath('message', 'This school does not use this feature.');
    $this->postJson("/api/v1/portal/leave/{$waiting->id}/cancel")->assertNotFound();
    $this->getJson('/api/v1/portal/leave')->assertOk()->assertJsonPath('data.can_request', false)->assertJsonPath('data.mine.0.id', $waiting->id);
    expect($this->getJson('/api/v1/portal/overview')->json('data.features'))->toContain('attendance')->not->toContain('leave');

    Sanctum::actingAs($this->classTeacher, ['portal']);
    $this->postJson('/api/v1/portal/leave', $request)->assertNotFound();
    $this->getJson('/api/v1/portal/leave')->assertOk()->assertJsonPath('data.can_request', false)->assertJsonPath('data.to_review.0.id', $waiting->id);
    $this->postJson("/api/v1/portal/leave/{$waiting->id}/decision", ['decision' => 'approve'])->assertOk()->assertJsonPath('data.status', 'approved');

    expect(LeaveRequest::count())->toBe(1);
    $this->actingAs(schoolAdmin())->get(route('admin.attendance.leave.index', ['status' => 'approved']))->assertOk()->assertSee('Fever');
});

it('tells the app it may request leave while the switch is on', function () {
    Sanctum::actingAs($this->guardian, ['portal']);
    $this->getJson('/api/v1/portal/leave')->assertOk()->assertJsonPath('data.can_request', true);
    expect($this->getJson('/api/v1/portal/overview')->json('data.features'))->toContain('leave');

    Sanctum::actingAs($this->child, ['portal']); // students ask their parent
    $this->getJson('/api/v1/portal/leave')->assertOk()->assertJsonPath('data.can_request', false);
});
