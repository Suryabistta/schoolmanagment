<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\Event;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Models\Holiday;
use App\Models\Homework;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Services\Attendance\AttendanceService;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Support\SchoolWeek;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/** Guardian of the given students, signed in to the app on the test school. */
function signedInParent(Student ...$students): Guardian
{
    $guardian = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '98'.random_int(10000000, 99999999)]);
    $guardian->forceFill(['app_pin' => Hash::make('246810')])->save();
    foreach ($students as $s) {
        $s->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $s->school_id]);
    }
    Sanctum::actingAs($guardian, ['portal']);

    return $guardian;
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00'); // a Monday
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->other = makeStudent('Mina', $this->s['g5b'], $this->s['year'], 1);
    $this->maths = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Mathematics', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
});

afterEach(fn () => Carbon::setTestNow());

it('uses the school\'s weekly days off instead of assuming Saturday', function () {
    $attendance = app(AttendanceService::class);
    expect($attendance->holidayOn(Carbon::parse('2026-11-28')))->toBe('Saturday') // default
        ->and($attendance->holidayOn(Carbon::parse('2026-11-22')))->toBeNull();

    $this->actingAs(schoolAdmin())->put(route('admin.settings.update'), [
        'school_name' => 'Test School', 'date_display' => 'both', 'weekly_off_days' => ['0', '6'],
        'color_primary' => '#123456', 'color_secondary' => '#654321', 'color_accent' => '#abcdef',
    ])->assertRedirect();

    expect(SchoolWeek::offDays())->toBe([0, 6])
        ->and($attendance->holidayOn(Carbon::parse('2026-11-22')))->toBe('Sunday');
});

it('gives parents a month of their child\'s attendance with a summary', function () {
    signedInParent($this->child);
    $enrollment = $this->child->currentEnrollment;
    foreach (['2026-11-20' => 'present', '2026-11-22' => 'absent', '2026-11-23' => 'late'] as $date => $status) {
        StudentAttendance::create(['enrollment_id' => $enrollment->id, 'section_id' => $enrollment->section_id, 'academic_year_id' => $this->s['year']->id, 'date' => $date, 'status' => $status]);
    }

    $this->getJson('/api/v1/portal/attendance')
        ->assertOk()
        ->assertJsonPath('data.student.name', $this->child->fullName())
        ->assertJsonPath('data.summary.present', 1)
        ->assertJsonPath('data.summary.absent', 1)
        ->assertJsonPath('data.summary.late', 1)
        ->assertJsonPath('data.summary.percent', 66.7)
        ->assertJsonPath('data.days.0.date', '2026-11-23') // newest first, never in the future
        ->assertJsonPath('data.days.0.status', 'late');

    // Trend: 6 BS months, oldest first; this month 66.7%, earlier months empty (null, not 0).
    $trend = $this->getJson('/api/v1/portal/attendance')->json('data.trend');
    expect($trend)->toHaveCount(6)
        ->and(end($trend))->toMatchArray(['marked' => 3, 'percent' => 66.7])
        ->and($trend[0]['percent'])->toBeNull();

    $this->getJson('/api/v1/portal/attendance?student='.$this->other->id)->assertForbidden();

    // Home-screen widget: today's mark in the overview, and the month so far for the home screen.
    $this->getJson('/api/v1/portal/overview')
        ->assertJsonPath('data.today_attendance', 'late')
        ->assertJsonPath('data.attendance_month.days', 3)
        ->assertJsonPath('data.attendance_month.absent', 1)
        ->assertJsonPath('data.attendance_month.percent', 66.7);
});

it('shows dues and a signed link that opens the school\'s pay page for that child', function () {
    signedInParent($this->child);
    FeeInvoice::create([
        'student_id' => $this->child->id, 'enrollment_id' => $this->child->currentEnrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2026-12-01',
        'subtotal' => 250000, 'discount' => 0, 'amount' => 250000, 'fine' => 0, 'paid' => 50000, 'status' => InvoiceStatus::Partial,
    ]);

    $this->getJson('/api/v1/portal/fees')
        ->assertOk()
        ->assertJsonPath('data.total_due', 200000)
        ->assertJsonPath('data.year_billed', 250000)
        ->assertJsonPath('data.year_paid', 50000);
    $this->getJson('/api/v1/portal/overview')->assertJsonPath('data.fees_due.amount', Money::format(200000))
        ->assertJsonPath('data.fees_due.overdue', false);
    $this->getJson('/api/v1/portal/fees')
        ->assertJsonPath('data.dues.0.invoice_no', 'INV-1')
        ->assertJsonPath('data.dues.0.is_overdue', false)
        ->assertJsonPath('data.pay_url', null); // no gateway configured in tests

    // The signed link itself: valid → identifies the child; tampered → refused.
    $url = URL::temporarySignedRoute('fees.pay.app', now()->addMinutes(30), ['student' => $this->child->id]);
    $this->get($url)->assertRedirect(route('fees.pay.dues'))->assertSessionHas('fee_student_id', $this->child->id);
    $this->get(str_replace('/app/'.$this->child->id, '/app/'.$this->other->id, $url))->assertForbidden();
});

it('tells parents about advance held, excess on a receipt and test-mode receipts', function () {
    signedInParent($this->child);
    FeeInvoice::create([
        'student_id' => $this->child->id, 'enrollment_id' => $this->child->currentEnrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2026-12-01',
        'subtotal' => 100000, 'discount' => 0, 'amount' => 100000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $receipt = app(PaymentService::class)->record($this->child, 150000, PaymentMethod::Cash, today(), by: schoolAdmin(), tendered: 150000, keepAdvance: true);

    $data = $this->getJson('/api/v1/portal/fees')->assertOk()->json('data');
    expect($data['advance'])->toBe(50000)
        ->and($data['advance_formatted'])->toBe(Money::format(50000))
        ->and($data['payments'][0])->toMatchArray(['receipt_no' => $receipt->receipt_no, 'is_test' => false, 'excess' => 50000]);

    $receipt->forceFill(['is_test' => true])->save();
    expect($this->getJson('/api/v1/portal/fees')->json('data.payments.0.is_test'))->toBeTrue();
});

it('shows only published exam results', function () {
    signedInParent($this->child);
    $first = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'First Terminal', 'weightage' => 50, 'sort_order' => 1]);
    $second = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'Second Terminal', 'weightage' => 50, 'sort_order' => 2]);
    $first->forceFill(['published_at' => now()])->save();
    foreach ([$first, $second] as $term) {
        Mark::create(['exam_term_id' => $term->id, 'enrollment_id' => $this->child->currentEnrollment->id, 'subject_id' => $this->maths->id, 'theory' => 82]);
    }

    $this->getJson('/api/v1/portal/results')
        ->assertOk()
        ->assertJsonCount(1, 'data.terms')
        ->assertJsonPath('data.terms.0.term', 'First Terminal')
        ->assertJsonPath('data.terms.0.subjects.0.name', 'Mathematics')
        ->assertJsonPath('data.terms.0.subjects.0.percent', 82)
        ->assertJsonPath('data.terms.0.passed', true);
});

it('lists holidays, weekly days off and events in the calendar', function () {
    signedInParent($this->child);
    Holiday::create(['date' => '2026-11-25', 'title' => 'Local festival']);
    Event::create(['title' => 'Sports day', 'status' => 'published', 'starts_at' => '2026-11-27 10:00:00']);

    $response = $this->getJson('/api/v1/portal/calendar')->assertOk();
    $holidays = collect($response->json('data.holidays'));

    expect($holidays->firstWhere('date', '2026-11-25')['type'])->toBe('holiday')
        ->and($holidays->firstWhere('date', '2026-11-28')['type'])->toBe('weekly_off')
        ->and($response->json('data.events.0.title'))->toBe('Sports day');
});

it('shows a class notice to that class\'s parents only, never publicly', function () {
    Notice::create(['title' => 'School closed Friday', 'status' => 'published', 'published_at' => now()->subHour()]);
    Notice::create(['title' => 'Grade 5A picnic', 'status' => 'published', 'published_at' => now()->subHour(), 'school_class_id' => $this->s['g5']->id, 'section_id' => $this->s['g5a']->id]);

    signedInParent($this->child);
    expect(collect($this->getJson('/api/v1/portal/notices')->assertOk()->json('data'))->pluck('title')->all())
        ->toContain('School closed Friday', 'Grade 5A picnic');

    signedInParent($this->other);
    expect(collect($this->getJson('/api/v1/portal/notices')->json('data'))->pluck('title')->all())->not->toContain('Grade 5A picnic');

    $this->app['auth']->forgetGuards();
    expect(collect($this->getJson('/api/v1/notices')->json('data'))->pluck('title')->all())->toBe(['School closed Friday']);
    $this->get('/notices')->assertDontSee('Grade 5A picnic');
});

it('lets a teacher take roll call and alerts parents once per new absence', function () {
    $fcm = new FakeFcm;
    $this->app->instance(FcmClient::class, $fcm);
    $user = teacher();
    $staff = StaffMember::create(['name' => 'Class Teacher', 'user_id' => $user->id, 'status' => 'active']);
    $this->s['g5a']->update(['class_teacher_id' => $staff->id]);
    Sanctum::actingAs($user, ['portal']);

    $this->getJson('/api/v1/portal/roll-call')->assertOk()->assertJsonPath('data.sections.0.id', $this->s['g5a']->id);
    $enrollmentId = $this->child->currentEnrollment->id;
    $roll = $this->getJson('/api/v1/portal/roll-call/'.$this->s['g5a']->id)->assertOk()->assertJsonPath('data.students.0.enrollment_id', $enrollmentId);
    expect($roll->json('data.locked'))->toBeFalse();

    $save = fn () => $this->putJson('/api/v1/portal/roll-call/'.$this->s['g5a']->id, ['attendance' => [$enrollmentId => ['status' => 'absent']]]);
    $save()->assertOk()->assertJsonPath('data.alerted', 1);
    $save()->assertOk()->assertJsonPath('data.alerted', 0); // re-saving does not alert again

    expect($fcm->sent)->toHaveCount(1)
        ->and($fcm->sent[0]['topic'])->toBe(PushService::studentTopic($this->child))
        ->and($fcm->sent[0]['title'])->toBe('Sita was marked absent');

    // Not their section, and not on a weekly day off.
    $this->putJson('/api/v1/portal/roll-call/'.$this->s['g5b']->id, ['attendance' => []])->assertForbidden();
    $this->putJson('/api/v1/portal/roll-call/'.$this->s['g5a']->id, ['date' => '2026-11-21', 'attendance' => [$enrollmentId => ['status' => 'present']]])
        ->assertStatus(422);
});

it('gives each child a private push topic and lists the school\'s features', function () {
    signedInParent($this->child);

    $me = $this->getJson('/api/v1/me')->assertOk();
    $topic = $me->json('data.children.0.push_topic');

    // Ends in a 20-character keyed hash, so it cannot be guessed from the student id.
    expect($topic)->toMatch('/^school-'.$this->school->id.'-student-'.$this->child->id.'-[0-9a-f]{20}$/')
        ->and($me->json('data.features'))->toContain('attendance', 'fees', 'exams');
});

it('limits class homework to the parent\'s own children', function () {
    $staff = StaffMember::create(['name' => 'T', 'status' => 'active']);
    foreach (['g5a' => 'Mine', 'g5b' => 'Not mine'] as $section => $title) {
        Homework::create(['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'section_id' => $this->s[$section]->id,
            'subject_id' => $this->maths->id, 'staff_id' => $staff->id, 'title' => $title, 'description' => 'x', 'assigned_on' => today(), 'due_on' => today()->addDay()]);
    }
    signedInParent($this->child);

    expect(collect($this->getJson('/api/v1/homework')->assertOk()->json('data'))->pluck('title')->all())->toBe(['Mine']);
    $this->getJson('/api/v1/timetable?section_id='.$this->s['g5b']->id)->assertForbidden();
});

it('shows homework and the timetable for the chosen child of a parent with two children', function () {
    $staff = StaffMember::create(['name' => 'T', 'status' => 'active']);
    foreach (['g5a' => 'Sita work', 'g5b' => 'Mina work'] as $section => $title) {
        Homework::create(['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'section_id' => $this->s[$section]->id,
            'subject_id' => $this->maths->id, 'staff_id' => $staff->id, 'title' => $title, 'description' => 'x', 'assigned_on' => today(), 'due_on' => today()->addDay()]);
    }
    $stranger = makeStudent('Hari', $this->s['g5b'], $this->s['year'], 2); // not this parent's
    signedInParent($this->child, $this->other);

    $titles = fn (string $q) => collect($this->getJson('/api/v1/homework'.$q)->assertOk()->json('data'))->pluck('title')->all();
    expect($titles('?student='.$this->child->id))->toBe(['Sita work'])
        ->and($titles('?student='.$this->other->id))->toBe(['Mina work']);

    $this->getJson('/api/v1/timetable?student='.$this->other->id)->assertOk();
    $this->getJson('/api/v1/homework?student='.$stranger->id)->assertForbidden();
    $this->getJson('/api/v1/timetable?student='.$stranger->id)->assertForbidden();
});

it('turns the app off when the school switches the portal module off', function () {
    signedInParent($this->child);
    app(ModuleManager::class)->override($this->school, 'portal', false);

    $this->getJson('/api/v1/me')->assertNotFound();
    $this->postJson('/api/v1/auth/logout')->assertOk(); // signing out still works
});

it('answers validation errors in Nepali when the app asks for it', function () {
    signedInParent($this->child);
    $this->withHeader('Accept-Language', 'ne')->postJson('/api/v1/portal/leave', [])
        ->assertStatus(422)
        ->assertJson(fn ($json) => $json->where('errors.reason.0', fn ($m) => preg_match('/\p{Devanagari}/u', $m) === 1)->etc());
});
