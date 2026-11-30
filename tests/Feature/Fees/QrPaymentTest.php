<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Models\User;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
    app(FeeSettings::class)->save(['fees_bank_requires_approval' => '1']);
});

/** Asha with an unpaid Rs 5,000 invoice due next month. */
function walletPayer(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2026-12-15',
        'subtotal' => 500000, 'discount' => 0, 'amount' => 500000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);

    return $student;
}

function counterReceipt(User $by, Student $student, string $method, string $rupees, ?string $reference = null): void
{
    test()->actingAs($by)->post("/admin/fees/collect/{$student->id}", ['amount' => $rupees, 'method' => $method, 'reference' => $reference, 'paid_on' => '2026-11-27']);
}

it('records a QR wallet payment at once, even while bank deposits need approval', function () {
    $asha = walletPayer();

    counterReceipt(accountant(), $asha, 'qr', '5000', 'FP-998877');

    expect(FeePayment::sole())->method->toBe(PaymentMethod::Qr)->approval->toBe('approved')->reference->toBe('FP-998877')->tendered->toBeNull()
        ->and(FeeInvoice::sole()->status)->toBe(InvoiceStatus::Paid);
});

it('asks for the QR transaction number', function () {
    $asha = walletPayer();

    $this->actingAs(accountant())->post("/admin/fees/collect/{$asha->id}", ['amount' => '5000', 'method' => 'qr', 'paid_on' => '2026-11-27'])
        ->assertSessionHasErrors(['reference' => 'Enter the voucher, cheque or QR transaction number.']);

    expect(FeePayment::count())->toBe(0);
});

it('keeps QR payments out of the cash in the cash book and shows them apart in the collection report', function () {
    $asha = walletPayer();
    $accountant = accountant();
    counterReceipt($accountant, $asha, 'cash', '1000');
    counterReceipt($accountant, $asha, 'qr', '2000', 'FP-1');
    $admin = schoolAdmin();

    $this->actingAs($admin)->get('/admin/fees/reports/cash-book?date=2026-11-27')->assertOk()
        ->assertViewHas('totalCash', 100000)
        ->assertViewHas('qrTotal', 200000)
        ->assertSee('QR / Wallet Receipts on');
    $this->actingAs($admin)->get('/admin/fees/reports/collection?from=2026-11-27&to=2026-11-27')->assertOk()
        ->assertViewHas('totalCollected', 300000)
        ->assertViewHas('methodsTotal', fn ($totals) => (int) $totals['qr'] === 200000 && (int) $totals['cash'] === 100000);
});
