<?php

use App\Enums\Fees\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\Fees\FeeCreditEntry;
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
        ->assertSessionHas('info', "Bank deposit {$deposit->receipt_no} approved. रु 5,100.00 is more than the current dues and was kept as the student's advance: it pays their next invoices, or can be refunded from the collect page.");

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

it('shows the excess kept as advance on the receipt and on the dues and collection reports', function () {
    $student = overdueStudent();
    $accountant = accountant();
    $admin = schoolAdmin();
    counterPayment($accountant, $student, 'bank', '5100');
    counterPayment($accountant, $student, 'cash', '5100');
    $deposit = FeePayment::where('method', 'bank')->sole();
    $this->actingAs($admin)->post("/admin/fees/receipts/{$deposit->id}/approve");

    $this->actingAs($admin)->get("/admin/fees/receipts/{$deposit->id}")->assertOk()
        ->assertSee('Kept as advance (pays the next invoices):');
    $this->actingAs($admin)->get('/admin/fees/reports/dues')->assertOk()
        ->assertViewHas('advanceTotal', 510000)
        ->assertSee('Advance held: रु 5,100.00 for 1 student(s)');
    $this->actingAs($admin)->get('/admin/fees/reports/collection')->assertOk()
        ->assertViewHas('excessTotal', 510000)
        ->assertSee('received above the dues');
});

it('warns the counter about a deposit still awaiting approval', function () {
    $student = overdueStudent();
    $accountant = accountant();
    counterPayment($accountant, $student, 'bank', '5100');

    $this->actingAs($accountant)->get("/admin/fees/collect/{$student->id}")->assertOk()
        ->assertSee('1 receipt(s) of रु 5,100.00 await admin approval');
});

it('refuses a counter payment above the dues until keeping the extra as advance is confirmed', function () {
    $student = overdueStudent();

    counterPayment(accountant(), $student, 'cash', '6000')
        ->assertSessionHasErrors(['amount' => 'The amount is रु 900.00 more than the dues (रु 5,100.00). Tick "Keep the extra as advance" to save it.']);

    expect(FeePayment::count())->toBe(0);
});

describe('cheque and QR / wallet approvals', function () {
    it('keeps a cheque taken by an accountant pending and out of the totals until a school admin approves it', function () {
        $student = overdueStudent();

        counterPayment(accountant(), $student, 'cheque', '5100')
            ->assertSessionHas('success', 'Receipt 2083/84-00001 saved. It waits for a school admin\'s approval and counts once approved.');

        $cheque = FeePayment::sole();
        expect($cheque->approval)->toBe('pending')
            ->and(FeeInvoice::sole()->paid)->toBe(0);
        $this->actingAs(schoolAdmin())->get('/admin/fees/reports/collection')->assertViewHas('totalCollected', 0);
        $this->get("/admin/fees/receipts/{$cheque->id}")->assertOk()
            ->assertSee('PENDING APPROVAL (Cheque awaiting verification by a school admin)')
            ->assertSee("Approve cheque V-1 once it has cleared into the school's bank account.");

        $this->post("/admin/fees/receipts/{$cheque->id}/approve")->assertSessionHas('success', "Cheque {$cheque->receipt_no} approved.");

        expect($cheque->fresh()->approval)->toBe('approved')
            ->and(FeeInvoice::sole()->status)->toBe(InvoiceStatus::Paid)
            ->and(AuditLog::where('action', 'fee.payment.approved')->sole()->auditable_id)->toBe($cheque->id);
        $this->get('/admin/fees/reports/collection')->assertViewHas('totalCollected', 510000);
    });

    it('counts a cheque at once when a school admin takes it or cheque approval is switched off', function (Closure $collector, array $settings) {
        app(FeeSettings::class)->save($settings);

        counterPayment($collector(), overdueStudent(), 'cheque', '5100')->assertRedirect();

        expect(FeePayment::sole()->approval)->toBe('approved')
            ->and(FeeInvoice::sole()->status)->toBe(InvoiceStatus::Paid);
    })->with([
        'school admin' => [fn () => schoolAdmin(), []],
        'approval switched off' => [fn () => accountant(), ['fees_cheque_requires_approval' => '0']],
    ]);

    it('counts a QR payment at once unless QR approval is switched on', function () {
        counterPayment(accountant(), overdueStudent(), 'qr', '5100');

        expect(FeePayment::sole()->approval)->toBe('approved');
    });

    it('keeps a QR payment pending while QR approval is on, and reopens nothing when an admin rejects it', function () {
        app(FeeSettings::class)->save(['fees_qr_requires_approval' => '1']);
        $student = overdueStudent();
        counterPayment(accountant(), $student, 'qr', '5100');
        $qr = FeePayment::sole();

        $this->actingAs(schoolAdmin())->post("/admin/fees/receipts/{$qr->id}/reject")->assertSessionHas('success', "QR / wallet {$qr->receipt_no} rejected.");

        expect($qr->fresh()->approval)->toBe('rejected')
            ->and(FeeInvoice::sole()->paid)->toBe(0)
            ->and(AuditLog::where('action', 'fee.payment.rejected')->sole()->auditable_id)->toBe($qr->id);
    });

    it('keeps the extra of a pending cheque as advance only once it is approved', function () {
        $student = overdueStudent();
        $this->actingAs(accountant())->post("/admin/fees/collect/{$student->id}", [
            'amount' => '6000', 'method' => 'cheque', 'reference' => 'CHQ-1', 'paid_on' => '2026-11-27', 'keep_advance' => '1',
        ])->assertRedirect();
        $cheque = FeePayment::sole();

        expect(FeeCreditEntry::count())->toBe(0);

        $this->actingAs(schoolAdmin())->post("/admin/fees/receipts/{$cheque->id}/approve");

        expect(FeeCreditEntry::balanceFor($student->id))->toBe(90000);
    });
});
