<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceKind;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeStructure;
use App\Models\Student;
use App\Services\Fees\ChargeService;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\PaymentService;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Asha borrowed a book due back 3 days ago. */
function lateBookIssue(): BookIssue
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    $book = Book::create(['accession_no' => 'LIB-77', 'title' => 'Hamro Nepal', 'author' => 'CDC Nepal', 'category' => 'Textbook', 'total_copies' => 1, 'available_copies' => 0]);

    return BookIssue::create(['book_id' => $book->id, 'student_id' => $student->id, 'issued_at' => '2026-11-10', 'due_at' => '2026-11-24', 'status' => 'issued']);
}

it('posts a late return fine at the fee settings rate to the student\'s dues', function () {
    $issue = lateBookIssue();
    app(FeeSettings::class)->save(['fees_library_fine_per_day' => '1000']);

    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue))->assertRedirect();

    $charge = FeeInvoice::sole();
    expect((float) $issue->fresh()->fine_amount)->toBe(30.0)
        ->and($charge)->kind->toBe(InvoiceKind::Charge)->amount->toBe(3000)->student_id->toBe($issue->student_id)
        ->description->toBe('Library fine: Hamro Nepal returned 3 days late')
        ->and($charge->items()->sole()->description)->toBe('Library fine: Hamro Nepal returned 3 days late');
});

it('only assesses the fine while the fees module is off', function () {
    $issue = lateBookIssue();
    app(ModuleManager::class)->override($this->school, 'fees', false);

    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue))
        ->assertSessionHas('status', 'Book marked returned successfully. Overdue fine of रु 15.00 assessed.');

    expect(FeeInvoice::count())->toBe(0);
});

/** Rs 5,000 the student left with the school earlier (a receipt with no dues to pay), held as advance. */
function advanceOfFiveThousand(Student $student): void
{
    app(PaymentService::class)->record($student, 500000, PaymentMethod::Cash, today(), null, schoolAdmin(), keepAdvance: true);
}

it('caps the fine of a long-overdue return and leaves the student\'s advance alone', function () {
    $issue = lateBookIssue();
    $issue->update(['issued_at' => '2000-01-01', 'due_at' => '2000-01-01']); // recorded before issue dates were bounded
    advanceOfFiveThousand($issue->student);
    $teacher = teacher();

    $this->actingAs($teacher)->post(route('admin.library.issues.return', $issue))
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'Overdue fine of रु 500.00 added'));

    $charge = FeeInvoice::charges()->sole();
    expect($charge)->amount->toBe(50000)->paid->toBe(0)->status->toBe(InvoiceStatus::Unpaid)->book_issue_id->toBe($issue->id)
        ->and((float) $issue->fresh()->fine_amount)->toBe(500.0)
        ->and(FeeCreditEntry::balanceFor($issue->student_id))->toBe(500000);
    $this->actingAs($teacher)->get(route('admin.fees.index'))->assertForbidden();
});

it('caps the fine at the school\'s own maximum', function () {
    $issue = lateBookIssue();
    app(FeeSettings::class)->save(['fees_library_fine_per_day' => '10000', 'fees_library_fine_maximum' => '20000']);

    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue))->assertRedirect();

    expect(FeeInvoice::charges()->sole()->amount)->toBe(20000)
        ->and((float) $issue->fresh()->fine_amount)->toBe(200.0);
});

it('leaves a library fine for the counter when the advance pays a new charge, and pays it when the collector applies the advance', function () {
    $issue = lateBookIssue();
    advanceOfFiveThousand($issue->student);
    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue));
    $fine = FeeInvoice::charges()->sole();
    $examHead = FeeHead::create(['name' => 'Exam form', 'frequency' => FeeFrequency::OneTime, 'is_active' => true]);

    $examCharge = app(ChargeService::class)->add(collect([$issue->student->currentEnrollment]), $examHead, 100000, 2083, 8)->sole();

    expect($examCharge->status)->toBe(InvoiceStatus::Paid)
        ->and($fine->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and(FeeCreditEntry::balanceFor($issue->student_id))->toBe(400000);

    $this->actingAs(accountant())->post(route('admin.fees.collect.apply-advance', $issue->student))->assertRedirect();

    expect($fine->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and(FeeCreditEntry::balanceFor($issue->student_id))->toBe(398500);
});

it('does not pay a library fine from the advance when the month\'s invoices are generated', function () {
    $issue = lateBookIssue();
    $student = $issue->student;
    advanceOfFiveThousand($student);
    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue));
    $tuition = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeStructure::create(['academic_year_id' => $student->currentEnrollment->academic_year_id, 'school_class_id' => $student->currentEnrollment->school_class_id, 'fee_head_id' => $tuition->id, 'amount' => 200000]);

    $this->post(route('admin.fees.invoices.store'), [
        'academic_year_id' => $student->currentEnrollment->academic_year_id, 'bs_year' => 2083, 'bs_month' => 9, 'due_day' => 15,
    ])->assertRedirect();

    expect(FeeInvoice::monthly()->sole()->status)->toBe(InvoiceStatus::Paid)
        ->and(FeeInvoice::charges()->sole()->status)->toBe(InvoiceStatus::Unpaid)
        ->and(FeeCreditEntry::balanceFor($student->id))->toBe(300000);
});

it('lets a school admin remove an unpaid library fine, which clears the fine on the book issue', function () {
    $issue = lateBookIssue();
    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue));
    $fine = FeeInvoice::charges()->sole();

    $this->delete(route('admin.fees.charges.destroy', $fine))->assertSessionHas('success', "Charge {$fine->invoice_no} removed.");

    expect(FeeInvoice::count())->toBe(0)
        ->and((float) $issue->fresh()->fine_amount)->toBe(0.0)
        ->and(AuditLog::where('action', 'fee.charge.removed')->sole()->changes)->toMatchArray(['invoice_no' => $fine->invoice_no, 'book_issue_id' => $issue->id]);
});
