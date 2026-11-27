<?php

use App\Enums\AttendanceStatus;
use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SmsLog;
use App\Models\Student;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Services\Sms\SmsSettings;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when messaging module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'messaging', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.messaging.index'))->assertNotFound();
});

it('renders messaging dashboard and compose form for admin', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.messaging.index'))
        ->assertOk()
        ->assertSee('SMS &amp; Messaging Gateway', false)
        ->assertSee('Compose SMS');

    $this->get(route('admin.messaging.compose'))
        ->assertOk()
        ->assertSee('Select Recipient Target')
        ->assertSee('All Parents / Guardians');
});

it('sends broadcast SMS and records in sms_logs', function () {
    $this->actingAs(schoolAdmin());

    $student = Student::create([
        'admission_no' => 'ADM-999',
        'first_name' => 'Aayush',
        'last_name' => 'Shrestha',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $guardian = Guardian::create([
        'name' => 'Ramesh Shrestha',
        'phone' => '9841234567',
    ]);
    $student->guardians()->attach($guardian, ['is_primary' => true, 'relation' => 'father', 'school_id' => current_school()->id]);

    Enrollment::create([
        'student_id' => $student->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'roll_no' => 1,
    ]);

    $this->post(route('admin.messaging.send'), [
        'target' => 'all_guardians',
        'purpose' => 'announcement',
        'message' => 'Dear Parents, school remains closed tomorrow on public holiday.',
    ])->assertRedirect(route('admin.messaging.logs', ['batch' => SmsLog::sole()->batch_id]))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('sms_logs', [
        'recipient_phone' => '9841234567',
        'status' => 'sent',
    ]);
});

it('updates SMS gateway settings', function () {
    $this->actingAs(schoolAdmin());

    $this->put(route('admin.messaging.settings.update'), [
        'sms_gateway' => 'sparrow',
        'sparrow_token' => 'test-sparrow-token',
        'sparrow_identity' => 'TheSchool',
        'sms_absence_enabled' => 1,
        'sms_fee_due_enabled' => 1,
    ])->assertRedirect(route('admin.messaging.settings'))
        ->assertSessionHas('status');

    expect(setting('sms_gateway'))->toBe('sparrow');
    expect(app(SmsSettings::class)->secret('sparrow_token'))->toBe('test-sparrow-token');
});

it('encodes old form input as a JavaScript string in Alpine state', function (string $route, string $field, string $key) {
    $breakout = "',x:alert(document.domain),y:'";

    $response = $this->actingAs(schoolAdmin())
        ->withSession(['_old_input' => [$field => $breakout]])
        ->get(route($route));

    $response->assertOk()
        ->assertSee("{$key}: '\\u0027,x:alert(document.domain),y:\\u0027'", false)
        ->assertDontSee($breakout, false);
})->with([
    'compose target' => ['admin.messaging.compose', 'target', 'target'],
    'compose message' => ['admin.messaging.compose', 'message', 'message'],
    'settings gateway' => ['admin.messaging.settings', 'sms_gateway', 'gateway'],
]);

it('sends absence alert SMS when student is marked absent', function () {
    $this->travelTo('2026-11-26 10:00'); // a school day, not the weekly day off
    $this->actingAs(schoolAdmin());

    app(SettingsService::class)->set([
        'sms_absence_enabled' => '1',
        'sms_gateway' => 'mock',
    ]);

    $student = Student::create([
        'admission_no' => 'ADM-888',
        'first_name' => 'Rohan',
        'last_name' => 'Khadka',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $guardian = Guardian::create([
        'name' => 'Bikash Khadka',
        'phone' => '9849999999',
    ]);
    $student->guardians()->attach($guardian, ['is_primary' => true, 'relation' => 'father', 'school_id' => current_school()->id]);

    $enrollment = Enrollment::create([
        'student_id' => $student->id,
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'section_id' => $this->s['g5a']->id,
        'roll_no' => 2,
    ]);

    $date = today();

    $this->put(route('admin.attendance.sections.update', [$this->s['g5a'], 'date' => $date->toDateString()]), [
        'attendance' => [
            $enrollment->id => [
                'status' => AttendanceStatus::Absent->value,
                'remark' => 'Unexcused',
            ],
        ],
    ])->assertRedirect();

    $this->assertDatabaseHas('sms_logs', [
        'recipient_phone' => '9849999999',
        'purpose' => 'absence_alert',
        'status' => 'sent',
    ]);
});
