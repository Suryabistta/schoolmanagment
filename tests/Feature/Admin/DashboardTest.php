<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\AdmissionInquiry;
use App\Models\AuditLog;
use App\Models\ContactInquiry;
use App\Models\Conversation;
use App\Models\ExamTerm;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeStructure;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\LeaveRequest;
use App\Models\Page;
use App\Models\StaffMember;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\TimetableSlot;
use App\Services\Dashboard\OnboardingChecklist;
use App\Services\Dashboard\RoleDashboard;
use App\Services\Dashboard\SchoolOverview;
use App\Services\Fees\PaymentService;
use App\Services\ModuleManager;
use App\Services\SettingsService;

/** A teacher who is class teacher of $section. */
function dashboardTeacher($section): array
{
    $user = teacher();
    $staff = StaffMember::create(['name' => 'Class Teacher', 'user_id' => $user->id, 'status' => 'active']);
    $section->update(['class_teacher_id' => $staff->id]);

    return [$user, $staff];
}

/** An unpaid monthly invoice of $amount paisa for the student, due $dueOn. */
function dashboardInvoice($student, $year, int $amount, string $dueOn, string $number = 'INV-1'): FeeInvoice
{
    return FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $year->id,
        'invoice_no' => $number, 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => today()->subMonth(), 'due_on' => $dueOn,
        'subtotal' => $amount, 'discount' => 0, 'amount' => $amount, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
}

/** Today's (or another day's) attendance for one student. */
function dashboardMark($student, $section, $year, string $status, $date = null): void
{
    StudentAttendance::create(['enrollment_id' => $student->currentEnrollment->id, 'section_id' => $section->id, 'academic_year_id' => $year->id,
        'date' => $date ?? today(), 'status' => $status]);
}

describe('getting started checklist', function () {
    it('shows a new school\'s admin every step, unticked', function () {
        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
            ->assertSee('Getting started')
            ->assertSee('0 of 7 steps done')
            ->assertSeeInOrder(['Set the academic year', 'Add classes and sections', 'Add subjects', 'Give staff their logins', 'Add students', 'Set up fees', 'Finish the website basics']);
    });

    it('ticks steps from the school\'s real data and leaves out modules that are off', function () {
        app(ModuleManager::class)->override(current_school(), 'fees', false);
        app(ModuleManager::class)->override(current_school(), 'exams', false);
        $s = schoolStructure();
        makeStudent('Sita', $s['g5a'], $s['year']);

        $steps = collect(app(OnboardingChecklist::class)->steps())->pluck('done', 'key')->all();

        expect($steps)->toBe(['year' => true, 'classes' => true, 'staff' => false, 'students' => true, 'website' => false]);
    });

    it('disappears once every step is done, and can be hidden only then', function () {
        $admin = schoolAdmin();
        $this->actingAs($admin)->post(route('admin.onboarding.dismiss'))->assertStatus(422);

        $s = schoolStructure();
        Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Science', 'code' => 'SCI-5', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 40]);
        StaffMember::create(['name' => 'Gita', 'user_id' => teacher()->id, 'status' => 'active']);
        makeStudent('Sita', $s['g5a'], $s['year']);
        $head = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
        FeeStructure::create(['academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'fee_head_id' => $head->id, 'amount' => 250000]);
        app(SettingsService::class)->set(['logo' => 'logos/logo.png', 'phone' => '01-5550000', 'address' => 'Kathmandu']);
        Page::where('slug', Page::INTRODUCTION)->update(['status' => 'published']);

        // Complete: the card goes away by itself; hiding it for the school still works.
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('Getting started')->assertDontSee('steps done');
        $this->actingAs($admin)->post(route('admin.onboarding.dismiss'))->assertRedirect('/admin');

        $this->actingAs($admin)->get('/admin')->assertDontSee('steps done');
    });

    it('is not shown to teachers', function () {
        $this->actingAs(teacher())->get('/admin')->assertOk()->assertDontSee('Getting started');
    });
});

it('shows a teacher their registers, marks, periods and leave, and no website boxes', function () {
    $this->travelTo('2026-11-23 09:00'); // a Monday
    $s = schoolStructure();
    [$user, $staff] = dashboardTeacher($s['g5a']);
    makeStudent('Sita', $s['g5a'], $s['year']);
    $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Science', 'code' => 'SCI-5', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 40]);
    SubjectTeacher::create(['academic_year_id' => $s['year']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id, 'staff_id' => $staff->id]);
    ExamTerm::create(['academic_year_id' => $s['year']->id, 'name' => 'First Terminal', 'weightage' => 100, 'sort_order' => 1]);
    TimetableSlot::create(['academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id, 'staff_id' => $staff->id, 'day_of_week' => 2, 'period_number' => 1, 'starts_at' => '10:00', 'ends_at' => '10:45']);
    ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);

    $this->actingAs($user)->get('/admin')->assertOk()
        ->assertSee('Attendance to take today')->assertSee('Grade 5 – A')->assertSee('Take attendance')
        ->assertSee('Marks to enter')->assertSee('First Terminal · Science · Grade 5 – A')->assertSee('0 of 1 entered')
        ->assertSee('Your periods today')->assertSee('10:00 - 10:45')
        ->assertSeeInOrder(['Classes today', 'Next:', 'Science, Grade 5 – A', 'at 10:00'])
        ->assertDontSee('New contact messages')->assertDontSee('Published pages');
});

it('tells a teacher when the day\'s registers are done', function () {
    $this->travelTo('2026-11-23 09:00');
    $s = schoolStructure();
    [$user] = dashboardTeacher($s['g5a']);
    $sita = makeStudent('Sita', $s['g5a'], $s['year']);
    StudentAttendance::create(['enrollment_id' => $sita->currentEnrollment->id, 'section_id' => $s['g5a']->id, 'academic_year_id' => $s['year']->id, 'date' => today(), 'status' => 'present', 'marked_by' => $user->id]);

    $this->actingAs($user)->get('/admin')->assertSee('All your registers are done for today.');
});

it('shows an accountant today\'s counter and dues, and no website boxes', function () {
    $this->travelTo('2026-11-23 09:00');
    $s = schoolStructure();
    $sita = makeStudent('Sita', $s['g5a'], $s['year']);
    FeeInvoice::create([
        'student_id' => $sita->id, 'enrollment_id' => $sita->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => today()->subMonth(), 'due_on' => today()->subDays(3),
        'subtotal' => 250000, 'discount' => 0, 'amount' => 250000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $accountant = accountant();
    app(PaymentService::class)->record($sita, 100000, PaymentMethod::Cash, today(), by: $accountant);

    $this->actingAs($accountant)->get('/admin')->assertOk()
        ->assertSee('Fees today')->assertSee('Collect fees')
        ->assertSeeInOrder(['Collected today', 'रु 1,000', '1 receipt', 'by you: रु 1,000'])
        ->assertSeeInOrder(['Dues still to collect', 'रु 1,500', '1 student owes'])
        ->assertSeeInOrder(['Today by payment method', 'Cash', 'रु 1,000'])
        ->assertSeeInOrder(['Largest dues', 'Sita Testkumar', 'रु 1,500', 'Collect'])
        ->assertDontSee('Published pages')->assertDontSee('Getting started');
});

it('keeps the website boxes for content editors', function () {
    $this->actingAs(editor())->get('/admin')->assertOk()->assertSee('Published pages')->assertSee('New contact messages')->assertDontSee('Fees today');
});

describe('school figures', function () {
    beforeEach(function () {
        $this->travelTo('2026-11-23 09:00'); // a Monday, 7 Mangsir 2083
        $this->s = schoolStructure();
    });

    it('counts active students, this year\'s admissions and the split by gender', function () {
        $s = $this->s;
        makeStudent('Sita', $s['g5a'], $s['year']);
        makeStudent('Ram', $s['g5a'], $s['year'], attributes: ['gender' => 'male']);
        makeStudent('Old', $s['g6a'], $s['year'], attributes: ['admitted_on' => '2025-05-01']);
        makeStudent('Gone', $s['g6a'], $s['year'], attributes: ['status' => 'left']);

        expect(app(SchoolOverview::class)->students())
            ->toBe(['active' => 3, 'admittedThisYear' => 2, 'year' => '2083', 'girls' => 2, 'boys' => 1]);
    });

    it('shows today\'s attendance, the sections still to mark and the change since the last school day', function () {
        $s = $this->s;
        $sita = makeStudent('Sita', $s['g5a'], $s['year']);
        $ram = makeStudent('Ram', $s['g5a'], $s['year']);
        makeStudent('Hari', $s['g6a'], $s['year']);
        dashboardMark($sita, $s['g5a'], $s['year'], 'present', today()->subDay());
        dashboardMark($ram, $s['g5a'], $s['year'], 'present', today()->subDay());
        dashboardMark($sita, $s['g5a'], $s['year'], 'late');
        dashboardMark($ram, $s['g5a'], $s['year'], 'absent');

        $attendance = app(SchoolOverview::class)->attendance();

        expect($attendance)->toMatchArray(['holiday' => null, 'percent' => 50.0, 'present' => 1, 'marked' => 2, 'sections' => 2, 'sectionsMarked' => 1, 'change' => -50.0])
            ->and($attendance['trend'])->toBe([100.0, 50.0]);
    });

    it('adds up fee collection for today and the BS month, and what is still owed', function () {
        $s = $this->s;
        $sita = makeStudent('Sita', $s['g5a'], $s['year']);
        dashboardInvoice($sita, $s['year'], 250000, '2026-11-20');
        $payments = app(PaymentService::class);
        $payments->record($sita, 50000, PaymentMethod::Cash, today()->subDays(5), by: schoolAdmin()); // 2 Mangsir
        $payments->record($sita, 100000, PaymentMethod::Cash, today(), by: schoolAdmin());

        $overview = app(SchoolOverview::class);

        expect($overview->fees())->toMatchArray(['today' => 100000, 'receipts' => 1, 'month' => 150000, 'monthLabel' => 'Mangsir 2083'])
            ->and($overview->dues())->toMatchArray(['outstanding' => 100000, 'overdue' => 100000, 'studentsOwing' => 1, 'billed' => 250000, 'paid' => 150000, 'collectedPercent' => 60.0]);
    });

    it('charts the last school days\' attendance and every one of the last 30 days\' collection', function () {
        $s = $this->s;
        $sita = makeStudent('Sita', $s['g5a'], $s['year']);
        dashboardInvoice($sita, $s['year'], 250000, '2026-12-20');
        dashboardMark($sita, $s['g5a'], $s['year'], 'absent', today()->subDays(2));
        dashboardMark($sita, $s['g5a'], $s['year'], 'present');
        app(PaymentService::class)->record($sita, 120000, PaymentMethod::Cash, today()->subDays(3), by: schoolAdmin());

        $overview = app(SchoolOverview::class);
        $attendance = $overview->attendanceTrend();
        $fees = $overview->feeTrend();

        expect($attendance['values'])->toBe([0.0, 100.0])
            ->and($attendance['labels'])->toBe(['5 Man', '7 Man'])
            ->and($fees['values'])->toHaveCount(30)
            ->and($fees['values'][26])->toBe(1200.0)
            ->and(array_sum($fees['values']))->toBe(1200.0)
            ->and($fees['total'])->toBe(120000);
    });

    it('leaves out the figures of modules the school does not have', function () {
        app(ModuleManager::class)->override(current_school(), 'fees', false);
        app(ModuleManager::class)->override(current_school(), 'attendance', false);

        $overview = app(SchoolOverview::class);

        expect($overview->fees())->toBeNull()->and($overview->dues())->toBeNull()
            ->and($overview->attendance())->toBeNull()->and($overview->attendanceTrend())->toBeNull();
        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
            ->assertSee('Active students')->assertDontSee('Outstanding dues')->assertDontSee('Attendance today');
    });

    it('shows the figures on the admin dashboard, each linking to its page', function () {
        $s = $this->s;
        $sita = makeStudent('Sita', $s['g5a'], $s['year']);
        dashboardMark($sita, $s['g5a'], $s['year'], 'present');

        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
            ->assertSeeInOrder(['Active students', '1', 'Attendance today', '100%', '1 of 1 students present', 'Fees collected today', 'Outstanding dues'])
            ->assertSee('href="'.route('admin.attendance.index').'"', false)
            ->assertSee('href="'.route('admin.fees.reports.dues').'"', false)
            ->assertSee('Attendance, last 14 school days')->assertSee('Fee collection, last 30 days');
    });

    it('greets a school with no students with its setup steps and placeholders instead of zeros', function () {
        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
            ->assertSee('Getting started')
            ->assertSee('Admit your first student to see this.')
            ->assertDontSee('Attendance, last 14 school days')
            ->assertDontSee('Fee collection, last 30 days');
    });
});

describe('needs attention', function () {
    it('counts what is waiting for an admin, with where to deal with it', function () {
        $this->travelTo('2026-11-23 09:00');
        $s = schoolStructure();
        $sita = makeStudent('Sita', $s['g5a'], $s['year']);
        $guardian = Guardian::create(['name' => 'Ram', 'phone' => '9801234567']);
        dashboardInvoice($sita, $s['year'], 250000, '2026-12-20');
        app(PaymentService::class)->record($sita, 30000, PaymentMethod::Bank, today(), by: schoolAdmin())->forceFill(['approval' => 'pending'])->save();
        LeaveRequest::create(['type' => LeaveRequest::TYPE_STUDENT, 'student_id' => $sita->id, 'from_date' => '2026-11-24', 'to_date' => '2026-11-25', 'reason' => 'Fever', 'status' => 'pending']);
        Conversation::create(['student_id' => $sita->id, 'guardian_id' => $guardian->id, 'user_id' => teacher()->id, 'staff_unread' => 2, 'last_message_at' => now()]);
        AdmissionInquiry::create(['reference' => 'ADM-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'guardian_name' => 'Hari', 'student_name' => 'Gita', 'phone' => '9800000001', 'applying_grade' => 'Grade 1', 'status' => 'new']);
        ContactInquiry::create(['reference' => 'MSG-2083-0001', 'sequence' => 1, 'bs_year' => 2083, 'name' => 'Visitor', 'subject' => 'Hello', 'message' => 'A question']);

        $items = collect(app(RoleDashboard::class)->needsAttention(schoolAdmin()))->keyBy('key');

        expect($items->map->count->all())->toBe(['deposits' => 1, 'leave' => 1, 'registers' => 1, 'marks' => 0, 'messages' => 2, 'admissions' => 1, 'contact' => 1])
            ->and($items['deposits']['url'])->toBe(route('admin.fees.receipts.index', ['state' => 'pending']));
        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
            ->assertSeeInOrder(['Needs attention', 'Bank deposits to approve', 'Leave requests to decide', 'Sections without attendance today', 'Unread parent messages'])
            ->assertDontSee('Exam terms with marks missing');
    });

    it('counts exam terms that have started and still miss marks', function () {
        $s = schoolStructure();
        makeStudent('Sita', $s['g5a'], $s['year']);
        Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Science', 'code' => 'SCI-5', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 40]);
        ExamTerm::create(['academic_year_id' => $s['year']->id, 'name' => 'First Terminal', 'weightage' => 50, 'sort_order' => 1]);
        ExamTerm::create(['academic_year_id' => $s['year']->id, 'name' => 'Final', 'weightage' => 50, 'sort_order' => 2, 'starts_on' => today()->addMonth()]);

        $items = collect(app(RoleDashboard::class)->needsAttention(schoolAdmin()))->keyBy('key');

        expect($items['marks']['count'])->toBe(1);
    });

    it('shows a teacher only what a teacher deals with, and nothing of modules that are off', function () {
        app(ModuleManager::class)->override(current_school(), 'portal', false);

        expect(collect(app(RoleDashboard::class)->needsAttention(teacher()))->pluck('key')->all())->toBe(['leave', 'registers'])
            ->and(collect(app(RoleDashboard::class)->needsAttention(accountant()))->pluck('key')->all())->toBe(['leave']);
    });

    it('says all is caught up when nothing is waiting', function () {
        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()->assertSee('All caught up');
    });
});

describe('quick actions', function () {
    it('offers each role the jobs it may do, in the school\'s modules only', function () {
        $keys = fn ($user) => collect(app(RoleDashboard::class)->quickActions($user))->pluck('key')->all();

        expect($keys(schoolAdmin()))->toBe(['admit', 'attendance', 'fee', 'marks', 'homework', 'notice', 'sms', 'staff'])
            ->and($keys(teacher()))->toBe(['attendance', 'marks', 'homework'])
            ->and($keys(accountant()))->toBe(['fee', 'expense', 'receipts', 'dues', 'cash-book'])
            ->and($keys(editor()))->toBe(['notice', 'news', 'event', 'album']);

        app(ModuleManager::class)->override(current_school(), 'fees', false);
        expect($keys(schoolAdmin()))->not->toContain('fee');
    });

    it('links each tile to its page', function () {
        $this->actingAs(schoolAdmin())->get('/admin')->assertOk()
            ->assertSee('data-action="admit"', false)
            ->assertSee('href="'.route('admin.students.create').'"', false)
            ->assertSee('Collect fee');
    });
});

it('lists a teacher\'s homework falling due in the next few days', function () {
    $this->travelTo('2026-11-23 09:00');
    $s = schoolStructure();
    [$user, $staff] = dashboardTeacher($s['g5a']);
    $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Science', 'code' => 'SCI-5', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 40]);
    $homework = fn (string $title, string $due, string $status = 'assigned') => Homework::create([
        'academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id,
        'staff_id' => $staff->id, 'title' => $title, 'description' => 'Pages 10 to 12.', 'assigned_on' => '2026-11-20', 'due_on' => $due, 'status' => $status,
    ]);
    $homework('Plants worksheet', '2026-11-24');
    $homework('Due today', '2026-11-23');
    $homework('Next week', '2026-12-01');
    $homework('Already reviewed', '2026-11-24', 'reviewed');

    expect(app(RoleDashboard::class)->teacher($user)['homework']->pluck('title')->all())->toBe(['Due today', 'Plants worksheet']);
    $this->actingAs($user)->get('/admin')->assertOk()->assertSeeInOrder(['Homework due soon', 'Due today', 'Today', 'Plants worksheet', 'Tomorrow']);
});

it('keeps sign-ins and record views out of recent activity', function () {
    $admin = schoolAdmin();
    AuditLog::create(['school_id' => current_school()->id, 'user_id' => $admin->id, 'action' => 'login']);
    AuditLog::create(['school_id' => current_school()->id, 'user_id' => $admin->id, 'action' => 'student.viewed']);
    AuditLog::create(['school_id' => current_school()->id, 'user_id' => $admin->id, 'action' => 'settings.updated']);

    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSeeInOrder(['Recent activity', 'Settings updated'])
        ->assertDontSee('Student viewed');
});
