<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\ReceiptPaper;
use App\Models\AuditLog;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** A Rs 1,500 cash receipt for Asha's Mangsir invoice, taken by an accountant. */
function printableReceipt(): FeePayment
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => '2083-08-0001', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2026-12-01',
        'subtotal' => 150000, 'discount' => 0, 'amount' => 150000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    test()->actingAs(accountant())->post("/admin/fees/collect/{$student->id}", ['amount' => '1500', 'tendered' => '2000', 'method' => 'cash', 'paid_on' => '2026-11-27']);

    return FeePayment::sole();
}

it('sends the counter to the receipt print page after saving', function () {
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);

    $this->actingAs(accountant())->post("/admin/fees/collect/{$student->id}", ['amount' => '500', 'method' => 'cash', 'paid_on' => '2026-11-27', 'keep_advance' => '1'])
        ->assertRedirect(route('admin.fees.receipts.print', [FeePayment::sole(), 'autoprint' => 1]));
});

it('prints the receipt on its own A5 page with the amount in words', function () {
    $payment = printableReceipt();

    $this->get(route('admin.fees.receipts.print', $payment))->assertOk()
        ->assertSee('size: A5 portrait', false)
        ->assertSee('Rupees One Thousand Five Hundred Only')
        ->assertSee('रु 1,500.00')
        ->assertDontSee('Rs रु')
        ->assertDontSee('Skip to content')
        ->assertDontSee('Office copy');
});

it('prints office and student copies on A4 and remembers the paper for that collector only', function () {
    $payment = printableReceipt();

    $this->post(route('admin.fees.receipts.paper', $payment), ['paper' => 'a4'])
        ->assertRedirect(route('admin.fees.receipts.print', [$payment, 'paper' => 'a4']));

    expect(app(FeeSettings::class)->receiptPaper())->toBe(ReceiptPaper::A5);
    $this->get(route('admin.fees.receipts.print', $payment))->assertOk()
        ->assertSee('size: A4 portrait', false)
        ->assertSeeInOrder(['Office copy', 'Student copy']);
    $this->actingAs(accountant())->get(route('admin.fees.receipts.print', $payment))->assertOk()
        ->assertSee('size: A5 portrait', false);
});

it('prints on the school\'s default paper from fee settings unless the collector chose their own', function () {
    $payment = printableReceipt();
    $thermalCollector = accountant();
    $this->actingAs($thermalCollector)->post(route('admin.fees.receipts.paper', $payment), ['paper' => 'thermal']);

    $this->actingAs(schoolAdmin())->put(route('admin.fees.settings.update'), [
        'fees_due_day' => 15, 'fees_fine_grace_days' => 0, 'fees_receipt_paper' => 'a4', 'fees_esewa_mode' => 'sandbox', 'fees_khalti_mode' => 'sandbox',
    ])->assertSessionHasNoErrors();

    expect(AuditLog::where('action', 'fee.settings.updated')->sole()->changes)->toMatchArray(['fees_receipt_paper' => 'a4']);
    $this->actingAs(accountant())->get(route('admin.fees.receipts.print', $payment))->assertSee('size: A4 portrait', false);
    $this->actingAs($thermalCollector)->get(route('admin.fees.receipts.print', $payment))->assertSee('size: 80mm 297mm', false);
});

it('prints a narrow receipt for an 80 mm thermal printer', function () {
    $payment = printableReceipt();

    $this->get(route('admin.fees.receipts.print', [$payment, 'paper' => 'thermal']))->assertOk()
        ->assertSee('size: 80mm 297mm', false)
        ->assertSee('class="paper-thermal"', false);
});

it('rejects an unknown paper size', function () {
    $payment = printableReceipt();

    $this->post(route('admin.fees.receipts.paper', $payment), ['paper' => 'letter'])->assertSessionHasErrors('paper');

    expect(app(FeeSettings::class)->receiptPaper())->toBe(ReceiptPaper::A5);
});
