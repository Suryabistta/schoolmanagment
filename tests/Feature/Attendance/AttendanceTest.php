<?php

use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Carbon;

// Fake data only. "Today" is Thursday 2026-11-19 (3 Mangsir 2083 BS).
beforeEach(function () {
    Carbon::setTestNow('2026-11-19 10:00:00');
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1);
    $this->bina = makeStudent('Bina', $this->s['g5a'], $this->s['year'], 2);
    $this->chiran = makeStudent('Chiran', $this->s['g6a'], $this->s['year'], 1);
    $this->e = fn ($student) => $student->enrollments()->first()->id;
});

afterEach(fn () => Carbon::setTestNow());

function markPayload(array $statuses, string $date = '2026-11-19'): array
{
    return ['date' => $date, 'attendance' => collect($statuses)->map(fn ($s) => ['status' => $s, 'remark' => ''])->all()];
}

function classTeacherOf($section): User
{
    $user = teacher();
    $staff = StaffMember::create(['name' => 'Teacher Testkumar', 'user_id' => $user->id, 'status' => 'active']);
    $section->update(['class_teacher_id' => $staff->id]);

    return $user;
}

it('lets an admin mark a section with a mark-all-present grid and audits later edits', function () {
    $this->actingAs(schoolAdmin());
    $g5a = $this->s['g5a'];

    $this->get('/admin/attendance')->assertOk()->assertSee('Grade 5 – A');
    $this->get("/admin/attendance/sections/{$g5a->id}?date=2026-11-19")->assertOk()
        ->assertSee('Mark all present')->assertSee('Asha')->assertSee('Bina')->assertDontSee('Chiran');

    $a = ($this->e)($this->asha);
    $b = ($this->e)($this->bina);
    $this->put("/admin/attendance/sections/{$g5a->id}", markPayload([$a => 'present', $b => 'absent']))
        ->assertRedirect()->assertSessionHas('success');

    expect(StudentAttendance::count())->toBe(2)
        ->and(StudentAttendance::where('enrollment_id', $b)->first()->status->value)->toBe('absent')
        ->and(AuditLog::where('action', 'attendance.marked')->count())->toBe(1)
        ->and(AuditLog::where('action', 'attendance.updated')->count())->toBe(0);

    $this->put("/admin/attendance/sections/{$g5a->id}", markPayload([$a => 'present', $b => 'late']));
    $log = AuditLog::where('action', 'attendance.updated')->sole();
    expect($log->changes['changes'])->toBe([['enrollment_id' => $b, 'from' => 'absent', 'to' => 'late']])
        ->and(StudentAttendance::count())->toBe(2);
});

it('ignores enrollments from other sections', function () {
    $this->actingAs(schoolAdmin());
    $this->put("/admin/attendance/sections/{$this->s['g5a']->id}", markPayload([($this->e)($this->chiran) => 'present']));

    expect(StudentAttendance::count())->toBe(0);
});

it('lets a teacher mark only their own sections and accountants only read', function () {
    $teacher = classTeacherOf($this->s['g5a']);
    $this->actingAs($teacher);

    $this->get('/admin/attendance')->assertOk()->assertSee('Grade 5 – A')->assertDontSee('Grade 6 – A');
    $this->put("/admin/attendance/sections/{$this->s['g5a']->id}", markPayload([($this->e)($this->asha) => 'present']))->assertRedirect();
    $this->get("/admin/attendance/sections/{$this->s['g6a']->id}")->assertForbidden();
    $this->put("/admin/attendance/sections/{$this->s['g6a']->id}", markPayload([($this->e)($this->chiran) => 'present']))->assertForbidden();
    $this->get("/admin/attendance/register?section={$this->s['g6a']->id}")->assertForbidden();
    $this->get('/admin/attendance/holidays')->assertForbidden();
    $this->get('/admin/attendance/staff')->assertForbidden();
    expect(StudentAttendance::count())->toBe(1);

    $this->actingAs(accountant());
    $this->get("/admin/attendance/sections/{$this->s['g5a']->id}")->assertOk()->assertSee('Read-only')->assertDontSee('Mark all present');
    $this->put("/admin/attendance/sections/{$this->s['g5a']->id}", markPayload([($this->e)($this->bina) => 'absent']))->assertForbidden();
    $this->get("/admin/attendance/register?section={$this->s['g6a']->id}")->assertOk();

    $this->actingAs(editor())->get('/admin/attendance')->assertForbidden();
});

it('locks old days for teachers but not for admins', function () {
    $teacher = classTeacherOf($this->s['g5a']);
    $old = '2026-11-05'; // Thursday, 14 days ago (default lock: 7 days)
    $payload = markPayload([($this->e)($this->asha) => 'absent'], $old);

    $this->actingAs($teacher)->put("/admin/attendance/sections/{$this->s['g5a']->id}", $payload)->assertSessionHas('error');
    $this->get("/admin/attendance/sections/{$this->s['g5a']->id}?date={$old}")->assertSee('Locked');
    expect(StudentAttendance::count())->toBe(0);

    $this->actingAs(schoolAdmin())->put("/admin/attendance/sections/{$this->s['g5a']->id}", $payload)->assertSessionHas('success');
    expect(StudentAttendance::count())->toBe(1);
});

it('does not take attendance on Saturdays, holidays or future days', function () {
    $this->actingAs(schoolAdmin());
    $g5a = $this->s['g5a']->id;
    $entry = [($this->e)($this->asha) => 'present'];

    $this->put("/admin/attendance/sections/{$g5a}", markPayload($entry, '2026-11-14'))->assertSessionHas('error'); // Saturday
    $this->put("/admin/attendance/sections/{$g5a}", markPayload($entry, '2026-11-20'))->assertSessionHas('error'); // future
    Holiday::create(['date' => '2026-11-18', 'title' => 'Test festival']);
    $this->put("/admin/attendance/sections/{$g5a}", markPayload($entry, '2026-11-18'))->assertSessionHas('error');
    $this->get("/admin/attendance/sections/{$g5a}?date=2026-11-18")->assertSee('Test festival');

    expect(StudentAttendance::count())->toBe(0);
});

it('manages the holiday calendar with BS dates', function () {
    $this->actingAs(schoolAdmin());

    $this->post('/admin/attendance/holidays', ['date_bs' => '2083-08-02', 'title' => 'Test holiday'])->assertSessionHas('success');
    $holiday = Holiday::sole();
    expect($holiday->date->toDateString())->toBe('2026-11-18');

    $this->post('/admin/attendance/holidays', ['date' => '2026-11-18', 'title' => 'Again'])->assertSessionHasErrors('date');
    $this->post('/admin/attendance/holidays', ['date_bs' => '2083-13-40', 'title' => 'Bad'])->assertSessionHasErrors('date');
    $this->get('/admin/attendance/holidays?year=2083')->assertOk()->assertSee('Test holiday');

    $this->delete("/admin/attendance/holidays/{$holiday->id}")->assertSessionHas('success');
    expect(Holiday::count())->toBe(0);
});

it('shows a monthly BS register and exports it as CSV', function () {
    $this->actingAs(schoolAdmin());
    $g5a = $this->s['g5a'];
    $this->put("/admin/attendance/sections/{$g5a->id}", markPayload([($this->e)($this->asha) => 'present', ($this->e)($this->bina) => 'leave']));

    $this->get("/admin/attendance/register?section={$g5a->id}&year=2083&month=8")->assertOk()
        ->assertSee('Mangsir 2083 BS')->assertSee('Asha')->assertSee('Bina');

    $csv = $this->get("/admin/attendance/register/export?section={$g5a->id}&year=2083&month=8")->assertOk()->streamedContent();
    $lines = array_map('str_getcsv', explode("\n", trim(substr($csv, 3))));
    $col = array_search('2083-08-03', $lines[0], true);
    expect($col)->not->toBeFalse()
        ->and($lines[1][2])->toBe('Asha Testkumar')->and($lines[1][$col])->toBe('P')
        ->and($lines[2][$col])->toBe('LV')
        ->and($lines[1][array_search('2083-08-05', $lines[0], true)])->toBe('H'); // 5 Mangsir 2083 = Saturday 21 Nov 2026
    expect(AuditLog::where('action', 'attendance.exported')->count())->toBe(1);
});

it('summarises attendance on the student profile', function () {
    $this->actingAs(schoolAdmin());
    $a = ($this->e)($this->asha);
    $this->put("/admin/attendance/sections/{$this->s['g5a']->id}", markPayload([$a => 'present'], '2026-11-19'));
    $this->put("/admin/attendance/sections/{$this->s['g5a']->id}", markPayload([$a => 'absent'], '2026-11-18'));

    $this->get("/admin/students/{$this->asha->id}")->assertOk()->assertSee('h-attendance', false)->assertSee('50%');
});

it('records simple daily staff attendance', function () {
    $this->actingAs(schoolAdmin());
    $staff = StaffMember::create(['name' => 'Staff Testkumar', 'status' => 'active']);

    $this->get('/admin/attendance/staff?date=2026-11-19')->assertOk()->assertSee('Staff Testkumar');
    $this->put('/admin/attendance/staff', ['date' => '2026-11-19', 'attendance' => [$staff->id => ['status' => 'present']]])->assertSessionHas('success');
    $this->put('/admin/attendance/staff', ['date' => '2026-11-19', 'attendance' => [$staff->id => ['status' => 'leave']]]);

    expect(StaffAttendance::sole()->status->value)->toBe('leave')
        ->and(AuditLog::where('action', 'staff_attendance.updated')->count())->toBe(1);
});

it('follows the attendance module and its students dependency', function () {
    $this->actingAs(schoolAdmin());
    app(ModuleManager::class)->override($this->school, 'attendance', false);
    $this->get('/admin/attendance')->assertNotFound();
    $this->get('/admin')->assertDontSee('/admin/attendance"', false);

    app(ModuleManager::class)->override($this->school, 'attendance', true);
    app(ModuleManager::class)->override($this->school, 'students', false);
    $this->get('/admin/attendance')->assertNotFound();

    app(ModuleManager::class)->override($this->school, 'students', true);
    $this->get('/admin/attendance')->assertOk();
});

it('never touches another school\'s sections or holidays', function () {
    $other = $this->makeSchool('other');
    [$section, $holiday] = app(CurrentSchool::class)->run($other, function () {
        $s = schoolStructure();

        return [$s['g5a'], Holiday::create(['date' => '2026-11-18', 'title' => 'Foreign holiday'])];
    });

    $this->actingAs(schoolAdmin());
    $this->get("/admin/attendance/sections/{$section->id}")->assertNotFound();
    $this->get("/admin/attendance/register?section={$section->id}")->assertNotFound();
    $this->delete("/admin/attendance/holidays/{$holiday->id}")->assertNotFound();
    $this->get("/admin/attendance/sections/{$this->s['g5a']->id}?date=2026-11-18")->assertDontSee('Foreign holiday');
});
