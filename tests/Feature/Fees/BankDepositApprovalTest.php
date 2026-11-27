<?php

use App\Enums\Fees\InvoiceStatus;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Models\User;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
    app(FeeSettings::class)->save(['fees_late_fine' => '10000', 'fees_bank_requires_approval' => '1']);
});

/** Asha with a Rs 5,000 invoice overdue since 15 Nov, so a Rs 100 late fine applies: Rs 5,100 is due. */
function overdueStudent(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 7, 'issued_on' => '2026-11-01', 'due_on' => '2026-11-15',
        'subtotal' => 500000, 'discount' => 0, 'amount' => 500000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);

    return $student;
}

function counterPayment(User $by, Student $student, string $method, string $rupees): TestResponse
{
    return test()->actingAs($by)->post("/admin/fees/collect/{$student->id}", [
        'amount' => $rupees, 'method' => $method, 'reference' => $method === 'cash' ? null : 'V-1', 'paid_on' => '2026-11-27',
    ]);
}

it('charges the fine once and keeps the excess when a deposit is approved after the dues were paid in cash', function () {
    $student = overdueStudent();
    $accountant = accountant();
    counterPayment($accountant, $student, 'bank', '5100')->assertRedirect();
    counterPayment($accountant, $student, 'cash', '5100')->assertRedirect();
    $deposit = FeePayment::where('method', 'bank')->sole();

    $this->actingAs(schoolAdmin())->post("/admin/fees/receipts/{$deposit->id}/approve")
        ->assertRedirect()
        ->assertSessionHas('info', "Bank deposit {$deposit->receipt_no} approved. रु 5,100.00 is more than the current dues and was not applied to any invoice: refund it or hold it as an advance.");

    $invoice = FeeInvoice::sole();
    $deposit->refresh();
    expect($invoice->fine)->toBe(10000)
        ->and($invoice->paid)->toBe(510000)
        ->and($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($deposit->approval)->toBe('approved')
        ->and($deposit->unallocated)->toBe(510000)
        ->and($deposit->fine)->toBe(0)
        ->and($deposit->allocations()->count())->toBe(0);
});

it('applies a deposit on approval against the dues as they are then', function () {
    $student = overdueStudent();
    $accountant = accountant();
    counterPayment($accountant, $student, 'bank', '5100')->assertRedirect();
    counterPayment($accountant, $student, 'cash', '2000')->assertRedirect();
    $deposit = FeePayment::where('method', 'bank')->sole();

    $this->actingAs(schoolAdmin())->post("/admin/fees/receipts/{$deposit->id}/approve")->assertRedirect();

    $deposit->refresh();
    expect(FeeInvoice::sole()->paid)->toBe(510000)
        ->and(FeeInvoice::sole()->fine)->toBe(10000)
        ->and($deposit->allocations()->sole()->amount)->toBe(310000)
        ->and($deposit->allocations()->sole()->fine)->toBe(0)
        ->and($deposit->unallocated)->toBe(200000);
});

it('shows the excess on the receipt and on the dues and collection reports', function () {
    $student = overdueStudent();
    $accountant = accountant();
    $admin = schoolAdmin();
    counterPayment($accountant, $student, 'bank', '5100');
    counterPayment($accountant, $student, 'cash', '5100');
    $deposit = FeePayment::where('method', 'bank')->sole();
    $this->actingAs($admin)->post("/admin/fees/receipts/{$deposit->id}/approve");

    $this->actingAs($admin)->get("/admin/fees/receipts/{$deposit->id}")->assertOk()
        ->assertSee('Excess, not applied to any invoice (refund or hold as advance):');
    $this->actingAs($admin)->get('/admin/fees/reports/dues')->assertOk()
        ->assertViewHas('excessTotal', 510000)
        ->assertSee('Excess payments: refund or hold as advance');
    $this->actingAs($admin)->get('/admin/fees/reports/collection')->assertOk()
        ->assertViewHas('excessTotal', 510000)
        ->assertSee('received above the dues');
});

it('warns the counter about a deposit still awaiting approval', function () {
    $student = overdueStudent();
    $accountant = accountant();
    counterPayment($accountant, $student, 'bank', '5100');

    $this->actingAs($accountant)->get("/admin/fees/collect/{$student->id}")->assertOk()
        ->assertSee('1 bank deposit(s) of रु 5,100.00 await admin approval');
});

it('still refuses a new counter payment above the dues', function () {
    $student = overdueStudent();

    counterPayment(accountant(), $student, 'cash', '6000')
        ->assertSessionHasErrors(['amount' => 'The amount is more than the dues (रु 5,100.00).']);

    expect(FeePayment::count())->toBe(0);
});
