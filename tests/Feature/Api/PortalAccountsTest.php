<?php

use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeInvoice;
use App\Models\Guardian;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Carbon::setTestNow('2026-11-23 10:00:00');
    $this->s = schoolStructure();
    $this->sita = makeStudent('Sita', $this->s['g5a'], $this->s['year'], 1);
    $this->mina = makeStudent('Mina', $this->s['g5b'], $this->s['year'], 2);
    $g = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9801111111']);
    $this->sita->guardians()->attach($g->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $this->sita->school_id]);

    $invoice = fn ($student, $no, $amount, $due, $month = 7) => FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $this->s['year']->id,
        'invoice_no' => $no, 'bs_year' => 2083, 'bs_month' => $month, 'issued_on' => today()->subMonth(), 'due_on' => $due,
        'subtotal' => $amount, 'discount' => 0, 'amount' => $amount, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);
    $invoice($this->sita, 'INV-1', 500000, today()->subDays(20));   // Rs 5,000 overdue 20 days
    $invoice($this->mina, 'INV-2', 300000, today()->subDays(3));    // Rs 3,000 overdue
    $invoice($this->mina, 'INV-3', 100000, today()->addDays(10), 8);   // not due yet
});

afterEach(fn () => Carbon::setTestNow());

it('lists defaulters biggest first with days overdue and a guardian to call', function () {
    Sanctum::actingAs(accountant(), ['portal']);

    $data = $this->getJson('/api/v1/portal/accounts/defaulters')->assertOk()->json('data');
    expect($data['count'])->toBe(2)
        ->and($data['students'][0])->toMatchArray(['name' => $this->sita->fullName(), 'due' => Money::format(500000), 'days_overdue' => 20, 'guardian_phone' => '9801111111'])
        ->and($data['students'][1]['due'])->toBe(Money::format(300000)); // the not-yet-due invoice is left out

    $g5b = $this->getJson('/api/v1/portal/accounts/defaulters?class='.$this->s['g5']->id)->json('data.count');
    expect($g5b)->toBe(2);
});

it('searches defaulters on the server and pages through them, with totals over every match', function () {
    Sanctum::actingAs(accountant(), ['portal']);

    $found = $this->getJson('/api/v1/portal/accounts/defaulters?q=Mina')->assertOk()->json('data');
    expect($found['count'])->toBe(1)
        ->and($found['total'])->toBe(Money::format(300000))
        ->and($found['students'])->toHaveCount(1)
        ->and($found['students'][0]['name'])->toBe($this->mina->fullName())
        ->and($found)->toMatchArray(['page' => 1, 'last_page' => 1, 'per_page' => 50]);

    $byAdmission = $this->getJson('/api/v1/portal/accounts/defaulters?q='.$this->sita->admission_no)->json('data');
    expect($byAdmission['count'])->toBe(1)->and($byAdmission['students'][0]['name'])->toBe($this->sita->fullName());

    $pastTheEnd = $this->getJson('/api/v1/portal/accounts/defaulters?page=2')->assertOk()->json('data');
    expect($pastTheEnd['count'])->toBe(2)
        ->and($pastTheEnd['students'])->toBe([])
        ->and($pastTheEnd['last_page'])->toBe(1);

    $this->getJson('/api/v1/portal/accounts/defaulters?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
});

it('summarises a day\'s collection by method and shows pending deposits', function () {
    app(SettingsService::class)->set(['fees_bank_requires_approval' => '1']);
    $acc = accountant();
    $payments = app(PaymentService::class);
    $payments->record($this->sita, 200000, PaymentMethod::Cash, today(), by: $acc);
    $payments->record($this->sita, 100000, PaymentMethod::Esewa, today(), reference: 'ES-1', by: $acc);
    $payments->record($this->mina, 50000, PaymentMethod::Bank, today(), reference: 'DEP-9', by: $acc); // needs approval
    Sanctum::actingAs($acc, ['portal']);

    $day = $this->getJson('/api/v1/portal/accounts/collections')->assertOk()->json('data');
    expect($day['total'])->toBe(Money::format(300000))
        ->and($day['receipts'])->toBe(2)
        ->and(collect($day['by_method'])->pluck('method')->all())->toContain('Cash', 'eSewa')
        ->and($day['pending'])->toHaveCount(1)
        ->and($day['can_approve'])->toBeFalse();

    $daily = $this->getJson('/api/v1/portal/accounts')->json('data.daily');
    expect($daily)->toHaveCount(14)
        ->and(end($daily))->toMatchArray(['date' => '2026-11-23', 'amount' => 300000]); // pending deposit not counted

    $this->getJson('/api/v1/portal/accounts/collections?date=2026-11-22')->assertOk()->assertJsonPath('data.receipts', 0);
    $this->getJson('/api/v1/portal/accounts/collections?date=2026-12-30')->assertStatus(422);

    // Accountants can't approve; admins can, once.
    $id = $day['pending'][0]['id'];
    $this->postJson("/api/v1/portal/accounts/payments/{$id}/decision", ['approve' => true])->assertForbidden();
    Sanctum::actingAs(schoolAdmin(), ['portal']);
    $this->postJson("/api/v1/portal/accounts/payments/{$id}/decision", ['approve' => true])->assertOk()->assertJsonPath('data.approval', 'approved');
    $this->postJson("/api/v1/portal/accounts/payments/{$id}/decision", ['approve' => false])->assertStatus(422);
    expect($this->getJson('/api/v1/portal/accounts/collections')->json('data.total'))->toBe(Money::format(350000));
});

it('keeps the money screens away from teachers and parents', function () {
    Sanctum::actingAs(teacher(), ['portal']);
    $this->getJson('/api/v1/portal/accounts/defaulters')->assertForbidden();
    $this->getJson('/api/v1/portal/accounts/collections')->assertForbidden();
});
