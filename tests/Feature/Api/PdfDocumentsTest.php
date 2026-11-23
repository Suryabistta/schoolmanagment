<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\ExamTerm;
use App\Models\Fees\FeeInvoice;
use App\Models\Mark;
use App\Models\Payroll;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Services\Fees\PaymentService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->child = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1, ['name_np' => 'सीता टेस्टकुमार']);
    $this->enrollment = $this->child->currentEnrollment;
});

it('downloads a fee receipt as PDF only through a valid signed link', function () {
    FeeInvoice::create([
        'student_id' => $this->child->id, 'enrollment_id' => $this->enrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => today(), 'due_on' => today()->addDays(10),
        'subtotal' => 250000, 'discount' => 0, 'amount' => 250000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $payment = app(PaymentService::class)->record($this->child, 250000, PaymentMethod::Cash, Carbon::today(), by: schoolAdmin());

    $url = URL::temporarySignedRoute('documents.receipt', now()->addMinutes(30), ['payment' => $payment->id]);
    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');

    $this->get(route('documents.receipt', $payment))->assertForbidden(); // not signed
});

it('downloads a report card for a published term only', function () {
    $subject = Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Nepali', 'name_np' => 'नेपाली', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $term = ExamTerm::create(['academic_year_id' => $this->s['year']->id, 'name' => 'First Terminal', 'weightage' => 100, 'sort_order' => 1]);
    Mark::create(['exam_term_id' => $term->id, 'enrollment_id' => $this->enrollment->id, 'subject_id' => $subject->id, 'theory' => 81]);
    $link = fn () => URL::temporarySignedRoute('documents.report-card', now()->addMinutes(30), ['enrollment' => $this->enrollment->id, 'term' => $term->id]);

    $this->get($link())->assertNotFound(); // not published yet

    $term->forceFill(['published_at' => now()])->save();
    $response = $this->get($link())->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('downloads a payslip as PDF only through a valid signed link', function () {
    $staff = StaffMember::create(['name' => 'Gita Karki', 'designation' => 'Teacher', 'status' => 'active']);
    $payroll = Payroll::create(['staff_id' => $staff->id, 'year_bs' => 2083, 'month_bs' => 7, 'basic_salary' => 30000,
        'total_allowance' => 5000, 'total_deduction' => 3000, 'net_salary' => 32000, 'payment_status' => 'paid', 'paid_at' => now(), 'payment_mode' => 'bank_transfer']);

    $url = URL::temporarySignedRoute('documents.payslip', now()->addMinutes(30), ['payroll' => $payroll->id]);
    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');

    $this->get(route('documents.payslip', $payroll))->assertForbidden();
});
