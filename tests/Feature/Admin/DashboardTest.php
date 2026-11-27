<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\ContactInquiry;
use App\Models\ExamTerm;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeStructure;
use App\Models\Page;
use App\Models\StaffMember;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\SubjectTeacher;
use App\Models\TimetableSlot;
use App\Services\Dashboard\OnboardingChecklist;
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

    it('lets the admin hide it only once every step is done', function () {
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

        $this->actingAs($admin)->get('/admin')->assertSee('Your school is set up')->assertSee('Hide this list');
        $this->actingAs($admin)->post(route('admin.onboarding.dismiss'))->assertRedirect('/admin');

        $this->actingAs($admin)->get('/admin')->assertDontSee('steps done')->assertDontSee('Your school is set up');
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
        ->assertSeeInOrder(['Collected today', 'रु 1,000.00', 'by you: रु 1,000.00'])
        ->assertSeeInOrder(['Dues still to collect', 'रु 1,500.00', '1 student owes'])
        ->assertDontSee('Published pages')->assertDontSee('Getting started');
});

it('keeps the website boxes for content editors', function () {
    $this->actingAs(editor())->get('/admin')->assertOk()->assertSee('Published pages')->assertSee('New contact messages')->assertDontSee('Fees today');
});
