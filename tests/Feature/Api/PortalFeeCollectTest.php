<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\AuditLog;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00');
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->accountant = accountant();
    $this->admin = schoolAdmin();
    app(SettingsService::class)->set(['fees_late_fine' => '10000', 'fees_fine_grace_days' => '0']); // Rs 100 once overdue

    $this->invoice = fn (Student $student, string $number, int $amount, Carbon $due, int $month) => FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => $number, 'bs_year' => 2083, 'bs_month' => $month, 'issued_on' => today()->subMonth(), 'due_on' => $due,
        'subtotal' => $amount, 'discount' => 0, 'amount' => $amount, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $this->overdue = ($this->invoice)($this->sita, 'INV-1', 500000, today()->subDays(20), 7);  // Rs 5,000 + Rs 100 late fine
    $this->upcoming = ($this->invoice)($this->sita, 'INV-2', 300000, today()->addDays(10), 8); // Rs 3,000, not due yet

    $this->collect = fn (array $body = [], ?Student $student = null) => $this->postJson('/api/v1/portal/accounts/collect/'.($student ?? $this->sita)->id, [
        'request_id' => (string) Str::uuid(), 'amount' => '5100', 'method' => 'cash', ...$body,
    ]);
});

afterEach(fn () => Carbon::setTestNow());

it('shows what the student owes today, with the late fine, advance, money awaiting approval and the methods allowed', function () {
    app(SettingsService::class)->set(['fees_bank_requires_approval' => '1']);
    app(PaymentService::class)->record($this->sita, 100000, PaymentMethod::Bank, today(), 'DEP-7', $this->accountant);
    Sanctum::actingAs($this->accountant, ['portal']);

    $data = $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertOk()->json('data');

    expect($data['student'])->toMatchArray(['id' => $this->sita->id, 'name' => 'Sita Testkumar', 'class' => 'Grade 5 – A', 'roll_no' => 1])
        ->and($data)->toMatchArray([
            'date_bs' => NepaliDate::bs(today(), 'Y-m-d'),
            'total_due' => 810000, 'total_due_formatted' => Money::format(810000),
            'fines' => 10000, 'advance' => 0, 'cash_handed_over' => false, 'can_waive_fine' => false,
        ])
        ->and(collect($data['dues'])->pluck('due')->all())->toBe([510000, 300000])
        ->and($data['dues'][0])->toMatchArray(['invoice_no' => 'INV-1', 'fine' => 10000, 'is_overdue' => true])
        ->and($data['pending'])->toHaveCount(1)
        ->and($data['pending'][0]['amount'])->toBe(Money::format(100000))
        ->and(collect($data['methods'])->pluck('value')->all())->toBe(['cash', 'qr', 'bank', 'cheque'])
        ->and(collect($data['methods'])->firstWhere('value', 'cash'))->toMatchArray(['needs_reference' => false, 'needs_approval' => false])
        ->and(collect($data['methods'])->firstWhere('value', 'bank'))->toMatchArray(['needs_reference' => true, 'needs_approval' => true]);

    // A school admin's own receipts never wait, and only they may waive a fine.
    Sanctum::actingAs($this->admin, ['portal']);
    $admin = $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertOk()->json('data');
    expect($admin['can_waive_fine'])->toBeTrue()
        ->and(collect($admin['methods'])->firstWhere('value', 'bank')['needs_approval'])->toBeFalse();
});

it('records cash with the change to give back and returns the receipt with a signed PDF link', function () {
    Sanctum::actingAs($this->accountant, ['portal']);
    $requestId = (string) Str::uuid();

    $receipt = ($this->collect)(['request_id' => $requestId, 'tendered' => '6000'])->assertCreated()->json('data');

    $payment = FeePayment::sole();
    expect($receipt)->toMatchArray([
        'id' => $payment->id, 'receipt_no' => $payment->receipt_no, 'amount' => Money::format(510000),
        'method' => 'cash', 'method_label' => 'Cash', 'approval' => 'approved', 'is_pending' => false,
        'paid_bs' => NepaliDate::bs(today(), 'Y-m-d'), 'fine' => Money::format(10000),
        'tendered' => Money::format(600000), 'change' => Money::format(90000), 'advance_kept' => null, 'replayed' => false,
    ])
        ->and($receipt['student'])->toMatchArray(['name' => 'Sita Testkumar', 'class' => 'Grade 5 – A'])
        ->and($payment->request_id)->toBe($requestId)
        ->and($payment->received_by)->toBe($this->accountant->id)
        ->and($this->overdue->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($this->upcoming->fresh()->paid)->toBe(0)
        ->and(AuditLog::where('action', 'fee.payment.recorded')->where('auditable_id', $payment->id)->exists())->toBeTrue();

    $pdf = $this->get($receipt['pdf_url'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
});

it('returns the same receipt when the app retries a collection, never taking the money twice', function () {
    Sanctum::actingAs($this->accountant, ['portal']);
    $requestId = (string) Str::uuid();

    $first = ($this->collect)(['request_id' => $requestId])->assertCreated()->json('data');
    // The connection dropped before the answer arrived; meanwhile the day's cash was handed over.
    FeeDayClosing::create([
        'user_id' => $this->accountant->id, 'closed_on' => today(), 'cash_total' => 510000, 'receipt_count' => 1,
        'handed_over_to' => $this->admin->id, 'handed_over_at' => now(),
    ]);
    $retry = ($this->collect)(['request_id' => strtoupper($requestId)])->assertOk()->json('data');

    expect($retry['id'])->toBe($first['id'])
        ->and($retry['receipt_no'])->toBe($first['receipt_no'])
        ->and($retry['replayed'])->toBeTrue()
        ->and(FeePayment::count())->toBe(1)
        ->and($this->overdue->fresh()->paid)->toBe(510000) // fee and late fine, once
        ->and($this->overdue->fresh()->fine)->toBe(10000);

    // Someone else's collection id is not a way to read their receipt.
    Sanctum::actingAs(accountant(), ['portal']);
    ($this->collect)(['request_id' => $requestId])->assertStatus(409);
    expect(FeePayment::count())->toBe(1);
});

it('keeps a bank deposit taken by an accountant waiting for an admin, and asks for its voucher number', function () {
    app(SettingsService::class)->set(['fees_bank_requires_approval' => '1']);
    Sanctum::actingAs($this->accountant, ['portal']);

    ($this->collect)(['method' => 'bank'])->assertUnprocessable()
        ->assertJsonValidationErrors(['reference' => 'Enter the voucher, cheque or QR transaction number.']);

    $receipt = ($this->collect)(['method' => 'bank', 'reference' => 'DEP-42'])->assertCreated()->json('data');
    expect($receipt)->toMatchArray(['approval' => 'pending', 'is_pending' => true, 'method_label' => 'Bank deposit voucher', 'reference' => 'DEP-42'])
        ->and($this->overdue->fresh()->paid)->toBe(0); // counts once approved

    Sanctum::actingAs($this->admin, ['portal']);
    expect(($this->collect)(['method' => 'bank', 'reference' => 'DEP-43'])->assertCreated()->json('data.approval'))->toBe('approved');
});

it('refuses more cash on a day the accountant already handed over, but not from a school admin', function () {
    foreach ([$this->accountant, $this->admin] as $collector) {
        FeeDayClosing::create([
            'user_id' => $collector->id, 'closed_on' => today(), 'cash_total' => 0, 'receipt_count' => 0,
            'handed_over_to' => $this->admin->id, 'handed_over_at' => now(),
        ]);
    }
    Sanctum::actingAs($this->accountant, ['portal']);

    $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertJsonPath('data.cash_handed_over', true);
    ($this->collect)()->assertUnprocessable()->assertJsonValidationErrors('method');
    ($this->collect)(['method' => 'cheque', 'reference' => 'CHQ-1'])->assertCreated(); // only cash is closed
    expect(FeePayment::count())->toBe(1);

    Sanctum::actingAs($this->admin, ['portal']);
    $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertJsonPath('data.cash_handed_over', false);
    ($this->collect)()->assertCreated();
});

it('keeps money above the dues as advance only when the collector says so', function () {
    Sanctum::actingAs($this->accountant, ['portal']);

    ($this->collect)(['amount' => '9000'])->assertUnprocessable()->assertJsonValidationErrors('keep_advance');
    expect(FeePayment::count())->toBe(0);

    $receipt = ($this->collect)(['amount' => '9000', 'keep_advance' => true])->assertCreated()->json('data');
    expect($receipt['advance_kept'])->toBe(Money::format(90000))
        ->and(app(PaymentService::class)->advance($this->sita))->toBe(90000);
});

it('waives the late fine only for a school admin', function () {
    $hari = makeStudent('Hari', $this->s['g5a'], $this->s['year'], 2, ['gender' => 'male']);
    $harisInvoice = ($this->invoice)($hari, 'INV-3', 500000, today()->subDays(20), 7);

    Sanctum::actingAs($this->accountant, ['portal']);
    expect(($this->collect)(['amount' => '5000', 'waive_fine' => true])->assertCreated()->json('data.fine'))->toBe(Money::format(10000))
        ->and($this->overdue->fresh()->status)->toBe(InvoiceStatus::Partial);

    Sanctum::actingAs($this->admin, ['portal']);
    expect(($this->collect)(['amount' => '5000', 'waive_fine' => true], $hari)->assertCreated()->json('data.fine'))->toBeNull()
        ->and($harisInvoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});

it('validates the collection', function () {
    Sanctum::actingAs($this->accountant, ['portal']);

    $this->postJson('/api/v1/portal/accounts/collect/'.$this->sita->id, [])->assertUnprocessable()
        ->assertJsonValidationErrors(['request_id', 'amount', 'method']);
    ($this->collect)(['request_id' => 'not-a-uuid'])->assertJsonValidationErrors('request_id');
    ($this->collect)(['method' => 'esewa', 'reference' => 'ES-1'])->assertJsonValidationErrors('method'); // online only through the gateway
    ($this->collect)(['amount' => 'five'])->assertJsonValidationErrors(['amount' => 'Enter the amount in rupees, e.g. 1500 or 1500.50.']);
    ($this->collect)(['tendered' => 'lots'])->assertJsonValidationErrors(['tendered' => 'Enter the cash received in rupees.']);
    ($this->collect)(['tendered' => '5000'])->assertJsonValidationErrors('amount'); // less cash than the amount
    expect(FeePayment::count())->toBe(0);
});

it('keeps collection away from teachers, parents and students', function (Authenticatable $account) {
    Sanctum::actingAs($account, ['portal']);

    $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertForbidden();
    ($this->collect)()->assertForbidden();
    expect(FeePayment::count())->toBe(0);
})->with([
    'teacher' => fn () => teacher(),
    'guardian' => fn () => Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9802222222']),
    'student' => fn () => $this->sita,
]);

it('asks for a sign-in', function () {
    $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertUnauthorized();
});

it('answers 404 when the school does not use fees', function () {
    app(ModuleManager::class)->override($this->school, 'fees', false);
    Sanctum::actingAs($this->accountant, ['portal']);

    $this->getJson('/api/v1/portal/accounts/collect/'.$this->sita->id)->assertNotFound();
    ($this->collect)()->assertNotFound();
});

it('never collects for another school\'s student', function () {
    $everest = $this->makeSchool('everest');
    $foreign = app(CurrentSchool::class)->run($everest, function () {
        $structure = schoolStructure();

        return makeStudent('Foreign', $structure['g5a'], $structure['year'], 1);
    });
    Sanctum::actingAs($this->accountant, ['portal']);

    $this->getJson('/api/v1/portal/accounts/collect/'.$foreign->id)->assertNotFound();
    $this->postJson('/api/v1/portal/accounts/collect/'.$foreign->id, ['request_id' => (string) Str::uuid(), 'amount' => '100', 'method' => 'cash'])
        ->assertNotFound();
    expect(app(CurrentSchool::class)->run($everest, fn () => FeePayment::count()))->toBe(0);
});
