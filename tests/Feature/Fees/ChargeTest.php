<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceKind;
use App\Enums\Fees\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeStructure;
use App\Models\Section;
use App\Models\Student;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00'); // 11 Mangsir 2083
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** @return array{0: Student, 1: Section, 2: FeeHead, 3: array<string, mixed>} Asha in Grade 5 A and an "Exam form fee" head. */
function chargeSetup(): array
{
    $s = schoolStructure();
    $head = FeeHead::create(['name' => 'Exam form fee', 'frequency' => FeeFrequency::OneTime, 'is_active' => true]);

    return [makeStudent('Asha', $s['g5a'], $s['year'], 1), $s['g5a'], $head, $s];
}

/** @param  array<string, mixed>  $fields */
function addCharge(FeeHead $head, array $fields): TestResponse
{
    return test()->post('/admin/fees/charges', [
        'fee_head_id' => $head->id, 'charge_amount' => '750', 'bs_year' => 2083, 'bs_month' => 8, ...$fields,
    ]);
}

it('charges one student a one-off fee that shows in dues and is collected like any invoice', function () {
    [$asha, , $head] = chargeSetup();
    $accountant = accountant();
    $this->actingAs($accountant);

    addCharge($head, ['target' => 'student', 'admission_no' => $asha->admission_no, 'note' => 'First terminal'])
        ->assertRedirect()->assertSessionHas('success', 'Exam form fee of रु 750.00 charged to Asha Testkumar.');

    $charge = FeeInvoice::sole();
    expect($charge)->kind->toBe(InvoiceKind::Charge)->amount->toBe(75000)->description->toBe('Exam form fee: First terminal')
        ->created_by->toBe($accountant->id)->due_on->toDateString()->toBe('2026-12-01')
        ->and(AuditLog::where('action', 'fee.charge.added')->sole()->changes)->toMatchArray(['amount' => 75000, 'students' => 1]);
    $this->get("/admin/fees/collect/{$asha->id}")->assertOk()->assertSee('Mangsir 2083 · Exam form fee: First terminal');

    $this->post("/admin/fees/collect/{$asha->id}", ['amount' => '750', 'method' => 'cash', 'paid_on' => '2026-11-27'])->assertRedirect();

    expect($charge->fresh())->paid->toBe(75000)->status->toBe(InvoiceStatus::Paid);
});

it('never adds a late fine to a one-off charge', function () {
    [$asha, , $head] = chargeSetup();
    app(FeeSettings::class)->save(['fees_late_fine' => '10000']);
    $this->actingAs(accountant());
    addCharge($head, ['target' => 'student', 'admission_no' => $asha->admission_no, 'due_on' => '2026-11-28']);
    $this->travelTo('2026-12-20 10:00:00');

    $this->get("/admin/fees/collect/{$asha->id}")->assertOk()->assertViewHas('total', 75000)->assertViewHas('fines', 0);
});

it('charges every active student of a section, apart from their monthly invoice', function () {
    [$asha, $section, $head, $s] = chargeSetup();
    makeStudent('Bina', $section, $s['year'], 2);
    makeStudent('Chandra', $section, $s['year'], 3, ['status' => 'left']);
    makeStudent('Dipa', $s['g5b'], $s['year'], 1);
    $tuition = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeStructure::create(['academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'fee_head_id' => $tuition->id, 'amount' => 200000]);
    $this->actingAs(schoolAdmin());

    addCharge($head, ['target' => 'section', 'section_id' => $section->id])
        ->assertSessionHas('success', 'Exam form fee of रु 750.00 charged to 2 students of Grade 5 – A.');
    $this->post('/admin/fees/invoices/generate', ['academic_year_id' => $s['year']->id, 'bs_year' => 2083, 'bs_month' => 8, 'due_day' => 15]);

    expect(FeeInvoice::charges()->with('student')->get()->map(fn ($i) => $i->student->first_name)->sort()->values()->all())->toBe(['Asha', 'Bina'])
        ->and(FeeInvoice::where('student_id', $asha->id)->orderBy('kind')->pluck('amount', 'kind')->all())->toBe(['charge' => 75000, 'monthly' => 200000]);
});

it('refuses a charge for a student not placed in a class this year', function () {
    [, , $head] = chargeSetup();
    $outsider = Student::create(['admission_no' => 'ADM-900', 'first_name' => 'Ramesh', 'last_name' => 'Thapa', 'gender' => 'male', 'status' => 'active', 'admitted_on' => '2026-04-14']);
    $this->actingAs(accountant());

    addCharge($head, ['target' => 'student', 'admission_no' => $outsider->admission_no])
        ->assertSessionHasErrors(['admission_no' => 'Ramesh Thapa is not placed in a class this academic year.']);

    expect(FeeInvoice::count())->toBe(0);
});

it('lets only a school admin remove a charge, and only while nothing is paid on it', function () {
    [$asha, , $head] = chargeSetup();
    $this->actingAs(accountant());
    addCharge($head, ['target' => 'student', 'admission_no' => $asha->admission_no]);
    addCharge($head, ['target' => 'student', 'admission_no' => $asha->admission_no, 'charge_amount' => '100']);
    [$paid, $unpaid] = FeeInvoice::orderBy('id')->get()->all();
    $this->post("/admin/fees/collect/{$asha->id}", ['amount' => '750', 'method' => 'cash', 'paid_on' => '2026-11-27']);

    $this->delete("/admin/fees/charges/{$unpaid->id}")->assertForbidden();
    $this->actingAs(schoolAdmin());
    $this->delete("/admin/fees/charges/{$paid->id}")
        ->assertSessionHas('error', 'This charge has a payment (or a bank deposit awaiting approval) against it. Cancel that receipt first.');

    expect(FeeInvoice::count())->toBe(2)->and($paid->fresh()->status)->toBe(InvoiceStatus::Paid);
});

it('removes an unpaid charge added by mistake', function () {
    [$asha, , $head] = chargeSetup();
    $this->actingAs(schoolAdmin());
    addCharge($head, ['target' => 'student', 'admission_no' => $asha->admission_no]);
    $charge = FeeInvoice::sole();

    $this->delete("/admin/fees/charges/{$charge->id}")->assertSessionHas('success', "Charge {$charge->invoice_no} removed.");

    $this->assertModelMissing($charge);
    expect(AuditLog::where('action', 'fee.charge.removed')->exists())->toBeTrue();
});
