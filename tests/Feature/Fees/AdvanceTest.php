<?php

use App\Enums\Fees\CreditEntryType;
use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Fees\FeeStructure;
use App\Models\Student;
use App\Services\ModuleManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Asha (Grade 5 A) with one unpaid Rs 5,000 invoice for Mangsir, due next month (no late fine). */
function advancePayer(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    unpaidInvoice($student, 'INV-1', 8, 500000);

    return $student;
}

function unpaidInvoice(Student $student, string $number, int $bsMonth, int $amount): FeeInvoice
{
    return FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $student->currentEnrollment->academic_year_id,
        'invoice_no' => $number, 'bs_year' => 2083, 'bs_month' => $bsMonth, 'issued_on' => '2026-11-17', 'due_on' => '2026-12-30',
        'subtotal' => $amount, 'discount' => 0, 'amount' => $amount, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
}

function payAtCounter(Student $student, string $rupees, bool $keepAdvance = true): TestResponse
{
    return test()->actingAs(accountant())->post("/admin/fees/collect/{$student->id}", [
        'amount' => $rupees, 'method' => 'cash', 'paid_on' => '2026-11-27', 'keep_advance' => $keepAdvance ? '1' : '0',
    ]);
}

it('keeps money paid above the dues as advance once the collector confirms it', function () {
    $asha = advancePayer();

    payAtCounter($asha, '6000')->assertRedirect()->assertSessionHas('success', 'Receipt 2083/84-00001 saved. रु 1,000.00 kept as advance.');

    $payment = FeePayment::sole();
    expect($payment->unallocated)->toBe(100000)
        ->and(FeeInvoice::sole()->status)->toBe(InvoiceStatus::Paid)
        ->and(FeeCreditEntry::sole())->type->toBe(CreditEntryType::Advance)->amount->toBe(100000)->fee_payment_id->toBe($payment->id);
    $this->get("/admin/fees/collect/{$asha->id}")->assertOk()->assertSee('Advance held')->assertSee('रु 1,000.00');
});

it('pays the next generated invoice from the advance', function () {
    $asha = advancePayer();
    $tuition = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeStructure::create(['academic_year_id' => $asha->currentEnrollment->academic_year_id, 'school_class_id' => $asha->currentEnrollment->school_class_id, 'fee_head_id' => $tuition->id, 'amount' => 200000]);
    payAtCounter($asha, '6000');

    $this->actingAs(schoolAdmin())->post('/admin/fees/invoices/generate', [
        'academic_year_id' => $asha->currentEnrollment->academic_year_id, 'bs_year' => 2083, 'bs_month' => 9, 'due_day' => 15,
    ])->assertRedirect();

    $poush = FeeInvoice::where('bs_month', 9)->sole();
    expect($poush)->paid->toBe(100000)->status->toBe(InvoiceStatus::Partial)
        ->and($poush->allocations()->sole())->from_advance->toBeTrue()->fee_payment_id->toBe(FeePayment::sole()->id)
        ->and(FeeCreditEntry::balanceFor($asha->id))->toBe(0);
});

it('applies the advance to dues already outstanding on request', function () {
    $s = schoolStructure();
    $asha = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    payAtCounter($asha, '1500');
    $invoice = unpaidInvoice($asha, 'INV-9', 8, 100000);

    $this->post("/admin/fees/collect/{$asha->id}/apply-advance")
        ->assertRedirect()->assertSessionHas('success', 'रु 1,000.00 of the advance applied to the dues.');

    expect($invoice->fresh())->paid->toBe(100000)->status->toBe(InvoiceStatus::Paid)
        ->and(FeeCreditEntry::balanceFor($asha->id))->toBe(50000)
        ->and(AuditLog::where('action', 'fee.advance.applied')->exists())->toBeTrue();
});

it('lets a school admin refund advance, and nobody refund more than is held', function () {
    $asha = advancePayer();
    payAtCounter($asha, '6000');
    $admin = schoolAdmin();

    $this->actingAs(accountant())->post("/admin/fees/collect/{$asha->id}/refund", [
        'refund_amount' => '500', 'refund_method' => 'cash', 'refund_note' => 'Parent asked for it back',
    ])->assertForbidden();
    $this->actingAs($admin)->post("/admin/fees/collect/{$asha->id}/refund", [
        'refund_amount' => '1500', 'refund_method' => 'cash', 'refund_note' => 'Parent asked for it back',
    ])->assertSessionHasErrors(['refund_amount' => 'The refund is more than the advance held (रु 1,000.00).']);
    $this->actingAs($admin)->post("/admin/fees/collect/{$asha->id}/refund", [
        'refund_amount' => '600', 'refund_method' => 'cheque', 'refund_reference' => 'CHQ-77', 'refund_note' => 'Parent asked for it back',
    ])->assertRedirect()->assertSessionHas('success', 'Refund of रु 600.00 recorded.');

    expect(FeeCreditEntry::balanceFor($asha->id))->toBe(40000)
        ->and(FeeCreditEntry::where('type', CreditEntryType::Refund->value)->sole())->amount->toBe(-60000)->reference->toBe('CHQ-77')->created_by->toBe($admin->id)
        ->and(AuditLog::where('action', 'fee.advance.refunded')->sole()->changes)->toMatchArray(['amount' => 60000, 'method' => 'cheque']);
});

it('reopens what a cancelled receipt paid, also through its advance, and takes the advance back', function () {
    $asha = advancePayer();
    payAtCounter($asha, '6000');
    $kartik = unpaidInvoice($asha, 'INV-2', 9, 30000);
    $this->post("/admin/fees/collect/{$asha->id}/apply-advance");
    $payment = FeePayment::sole();

    $this->actingAs(schoolAdmin())->post("/admin/fees/receipts/{$payment->id}/cancel", ['reason' => 'Entered for the wrong student'])->assertRedirect();

    expect(FeeInvoice::where('invoice_no', 'INV-1')->sole())->paid->toBe(0)->status->toBe(InvoiceStatus::Unpaid)
        ->and($kartik->fresh())->paid->toBe(0)->status->toBe(InvoiceStatus::Unpaid)
        ->and(FeeCreditEntry::balanceFor($asha->id))->toBe(0)
        ->and(FeeCreditEntry::where('type', CreditEntryType::Cancelled->value)->sole()->amount)->toBe(-70000);
});

it('refuses to cancel a receipt whose advance was refunded', function () {
    $asha = advancePayer();
    payAtCounter($asha, '6000');
    $admin = schoolAdmin();
    $this->actingAs($admin)->post("/admin/fees/collect/{$asha->id}/refund", ['refund_amount' => '1000', 'refund_method' => 'cash', 'refund_note' => 'Student left']);
    $payment = FeePayment::sole();

    $this->actingAs($admin)->post("/admin/fees/receipts/{$payment->id}/cancel", ['reason' => 'Entered for the wrong student'])
        ->assertSessionHas('error', "रु 1,000.00 of this receipt's advance has been refunded, so the receipt cannot be cancelled.");

    expect($payment->fresh()->status)->toBe('valid')->and(FeeInvoice::sole()->status)->toBe(InvoiceStatus::Paid);
});

it('turns excess recorded before the ledger existed into advance', function () {
    $asha = advancePayer();
    payAtCounter($asha, '5000');
    $payment = FeePayment::sole();
    $migration = require database_path('migrations/2026_11_27_133821_create_fee_credit_entries_table.php');
    $migration->down();
    DB::table('fee_payments')->where('id', $payment->id)->update(['unallocated' => 25000]);

    $migration->up();

    expect(FeeCreditEntry::sole())->type->toBe(CreditEntryType::Advance)->amount->toBe(25000)->fee_payment_id->toBe($payment->id)
        ->and(FeeCreditEntry::sole()->entry_on->toDateString())->toBe('2026-11-27');
});
