<?php

use App\Enums\AttendanceStatus;
use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2026-11-23 09:50:00'); // a Monday, before the default 10:00 start
    app(SettingsService::class)->set(['feature_staff_checkin' => '1']); // a school opts in (Settings → App & features)
    $this->teacher = teacher(['name' => 'Gita Miss']);
    $this->staff = StaffMember::create(['name' => 'Gita Miss', 'user_id' => $this->teacher->id, 'status' => 'active']);
});

it('checks a teacher in on time and out later, by the server\'s clock', function () {
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/check-in')->assertOk()
        ->assertJsonPath('data.linked', true)
        ->assertJsonPath('data.can_check_in', true)
        ->assertJsonPath('data.status', null)
        ->assertJsonPath('data.late_after', '10:15');
    $this->postJson('/api/v1/portal/check-in')->assertCreated()
        ->assertJsonPath('data.status', 'present')
        ->assertJsonPath('data.check_in', '09:50')
        ->assertJsonPath('data.can_check_in', false)
        ->assertJsonPath('data.can_check_out', true);
    $this->travelTo('2026-11-23 16:05:00');
    $this->postJson('/api/v1/portal/check-out')->assertOk()
        ->assertJsonPath('data.check_out', '16:05')
        ->assertJsonPath('data.can_check_out', false);

    $record = StaffAttendance::sole();
    expect($record->only(['staff_id', 'source', 'marked_by']))->toBe(['staff_id' => $this->staff->id, 'source' => 'app', 'marked_by' => $this->teacher->id])
        ->and($record->date->toDateString())->toBe('2026-11-23')
        ->and(AuditLog::whereIn('action', ['staff_attendance.checked_in', 'staff_attendance.checked_out'])->pluck('action')->all())
        ->toBe(['staff_attendance.checked_in', 'staff_attendance.checked_out']);
});

it('marks a check-in after the start time and grace minutes as late', function (string $time, string $status) {
    $this->travelTo("2026-11-23 {$time}");
    $accountant = accountant();
    StaffMember::create(['name' => 'Hari Accounts', 'user_id' => $accountant->id, 'status' => 'active']);
    Sanctum::actingAs($accountant, ['portal']);

    $this->postJson('/api/v1/portal/check-in')->assertCreated()->assertJsonPath('data.status', $status);
})->with([
    'at the end of the grace time' => ['10:15:00', 'present'],
    'a second after it' => ['10:15:01', 'late'],
]);

it('uses the school\'s own start time and grace minutes', function () {
    app(SettingsService::class)->set(['staff_day_starts_at' => '09:30', 'staff_late_after_minutes' => '10']);
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->postJson('/api/v1/portal/check-in')->assertCreated()->assertJsonPath('data.status', 'late')->assertJsonPath('data.late_after', '09:40');
});

it('changes nothing when checking in twice', function () {
    Sanctum::actingAs($this->teacher, ['portal']);
    $this->postJson('/api/v1/portal/check-in')->assertCreated();
    $this->travelTo('2026-11-23 10:30:00');

    $this->postJson('/api/v1/portal/check-in')->assertOk()->assertJsonPath('data.check_in', '09:50')->assertJsonPath('data.status', 'present');
    expect(StaffAttendance::count())->toBe(1);
});

it('refuses to check in on a holiday or a weekly day off', function (string $day, string $message) {
    Holiday::create(['date' => '2026-11-24', 'title' => 'Tihar']);
    $this->travelTo("{$day} 09:00:00");
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/check-in')->assertJsonPath('data.can_check_in', false);
    $this->postJson('/api/v1/portal/check-in')->assertUnprocessable()->assertJsonValidationErrors(['check_in' => $message]);
    expect(StaffAttendance::count())->toBe(0);
})->with([
    'holiday' => ['2026-11-24', 'There is no check-in today: Tihar.'],
    'Saturday' => ['2026-11-28', 'There is no check-in today: Saturday.'],
]);

it('lets the office\'s mark on the web win over the app', function () {
    $admin = schoolAdmin();
    StaffAttendance::create(['staff_id' => $this->staff->id, 'date' => '2026-11-23', 'status' => AttendanceStatus::Leave, 'marked_by' => $admin->id]);
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/check-in')->assertJsonPath('data.by_office', true)->assertJsonPath('data.can_check_in', false);
    $this->postJson('/api/v1/portal/check-in')->assertUnprocessable()
        ->assertJsonValidationErrors(['check_in' => 'The office has already marked your attendance today (Leave).']);
    $this->postJson('/api/v1/portal/check-out')->assertUnprocessable()->assertJsonValidationErrors(['check_out' => 'You have not checked in today.']);
});

it('lets the office change a checked-in day on the web and shows the check-in time there', function () {
    Sanctum::actingAs($this->teacher, ['portal']);
    $this->postJson('/api/v1/portal/check-in')->assertCreated();
    $admin = schoolAdmin();

    $this->actingAs($admin)->get(route('admin.attendance.staff.edit'))->assertOk()->assertSee('Checked in 09:50');
    $this->actingAs($admin)->put(route('admin.attendance.staff.update'), ['date' => '2026-11-23', 'attendance' => [$this->staff->id => ['status' => 'late', 'remark' => 'Came at 10:40']]])
        ->assertRedirect();

    $record = StaffAttendance::sole();
    expect($record->status)->toBe(AttendanceStatus::Late)
        ->and($record->source)->toBe('web')
        ->and($record->marked_by)->toBe($admin->id)
        ->and($record->check_in_at->format('H:i'))->toBe('09:50');
});

it('refuses to check out twice', function () {
    Sanctum::actingAs($this->teacher, ['portal']);
    $this->postJson('/api/v1/portal/check-in')->assertCreated();
    $this->postJson('/api/v1/portal/check-out')->assertOk();

    $this->postJson('/api/v1/portal/check-out')->assertUnprocessable()->assertJsonValidationErrors(['check_out' => 'You have already checked out today.']);
});

it('needs an account linked to a staff record', function () {
    Sanctum::actingAs(schoolAdmin(), ['portal']);

    $this->getJson('/api/v1/portal/check-in')->assertOk()->assertJsonPath('data.linked', false)->assertJsonPath('data.can_check_in', false);
    $this->postJson('/api/v1/portal/check-in')->assertUnprocessable();
    expect(StaffAttendance::count())->toBe(0);
});

it('keeps check-in to staff', function () {
    $s = schoolStructure();
    $child = makeStudent('Sita', $s['g5a'], $s['year']);
    foreach ([Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9801111111']), $child] as $account) {
        Sanctum::actingAs($account, ['portal']);
        $this->getJson('/api/v1/portal/check-in')->assertForbidden();
        $this->postJson('/api/v1/portal/check-in')->assertForbidden();
    }
});

it('answers 404 when the school does not use staff attendance', function (string $module) {
    app(ModuleManager::class)->override($this->school, $module, false);
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/check-in')->assertNotFound();
    $this->postJson('/api/v1/portal/check-in')->assertNotFound();
})->with(['attendance', 'staff']);

it('turns check-in off until the school switches it on, keeping the office\'s view of the day', function () {
    app(SettingsService::class)->set(['feature_staff_checkin' => '0']);
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->getJson('/api/v1/portal/check-in')->assertNotFound()->assertJsonPath('message', 'This school does not use this feature.');
    $this->postJson('/api/v1/portal/check-in')->assertNotFound();
    $this->postJson('/api/v1/portal/check-out')->assertNotFound();
    expect(StaffAttendance::count())->toBe(0)
        ->and($this->getJson('/api/v1/portal/overview')->json('data.features'))->not->toContain('staff_checkin');

    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $this->getJson('/api/v1/portal/admin/staff-attendance')->assertOk()->assertJsonPath('data.totals.staff', 1);
});

it('is off for a school that has never chosen', function () {
    Setting::where('key', 'feature_staff_checkin')->delete();
    app(SettingsService::class)->flush();
    Sanctum::actingAs($this->teacher, ['portal']);

    $this->postJson('/api/v1/portal/check-in')->assertNotFound();
});

it('shows school admins every staff member\'s day', function () {
    $admin = schoolAdmin();
    $mk = fn (string $name, string $status = 'active') => StaffMember::create(['name' => $name, 'status' => $status]);
    $late = $mk('Bishnu Late');
    $absent = $mk('Chandra Absent');
    $onLeave = $mk('Durga Leave');
    $away = $mk('Ganesh Away', 'on_leave');
    $mk('Ishwor Waiting');
    $mk('Left Person', 'left');
    StaffAttendance::create(['staff_id' => $this->staff->id, 'date' => '2026-11-23', 'status' => AttendanceStatus::Present, 'check_in_at' => now(), 'source' => 'app']);
    StaffAttendance::create(['staff_id' => $late->id, 'date' => '2026-11-23', 'status' => AttendanceStatus::Late, 'check_in_at' => now()->setTime(10, 40), 'source' => 'app']);
    StaffAttendance::create(['staff_id' => $absent->id, 'date' => '2026-11-23', 'status' => AttendanceStatus::Absent, 'marked_by' => $admin->id]);
    LeaveRequest::create(['type' => LeaveRequest::TYPE_STAFF, 'staff_id' => $onLeave->id, 'from_date' => '2026-11-22', 'to_date' => '2026-11-24', 'reason' => 'Wedding', 'status' => 'approved']);
    Sanctum::actingAs($admin, ['portal']);

    $data = $this->getJson('/api/v1/portal/admin/staff-attendance')->assertOk()
        ->assertJsonPath('data.date', '2026-11-23')
        ->assertJsonPath('data.holiday', null)
        ->assertJsonPath('data.totals', ['staff' => 6, 'checked_in' => 2, 'late' => 1, 'on_leave' => 2, 'absent' => 1, 'not_yet' => 1])
        ->json('data.staff');

    expect(collect($data)->mapWithKeys(fn ($row) => [$row['name'] => [$row['state'], $row['check_in']]])->all())->toBe([
        'Bishnu Late' => ['late', '10:40'],
        'Chandra Absent' => ['absent', null],
        'Durga Leave' => ['leave', null],
        'Ganesh Away' => ['leave', null],
        'Gita Miss' => ['present', '09:50'],
        'Ishwor Waiting' => ['not_yet', null],
    ]);
    $this->getJson('/api/v1/portal/admin/staff-attendance?date=2026-11-24')->assertUnprocessable(); // the future
    $this->getJson('/api/v1/portal/admin/staff-attendance?date=2026-11-22')->assertOk()->assertJsonPath('data.totals.not_yet', 4);
});

it('keeps the staff attendance overview to school admins', function () {
    foreach ([$this->teacher, accountant()] as $account) {
        Sanctum::actingAs($account, ['portal']);
        $this->getJson('/api/v1/portal/admin/staff-attendance')->assertForbidden();
    }
});
