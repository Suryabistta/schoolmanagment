<?php

use App\Enums\Fees\InvoiceStatus;
use App\Models\AuditLog;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Gateways\KhaltiGateway;
use App\Services\Fees\Gateways\VerificationResult;
use App\Services\Fees\PaymentService;
use App\Services\ModuleManager;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
    Http::preventStrayRequests();
});

/** Asha (Grade 5) with one unpaid Rs 5,000 invoice due next year, so no late fine applies. */
function onlinePayer(): Student
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1, ['date_of_birth' => '2015-05-15']);
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $s['year']->id,
        'invoice_no' => 'INV-1', 'bs_year' => 2083, 'bs_month' => 8, 'issued_on' => '2026-11-17', 'due_on' => '2027-01-15',
        'subtotal' => 500000, 'discount' => 0, 'amount' => 500000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);

    return $student;
}

function enableKhalti(string $mode): void
{
    app(FeeSettings::class)->save(['fees_khalti_enabled' => '1', 'fees_khalti_mode' => $mode, 'fees_khalti_secret_key' => 'test-khalti-key']);
}

/** Khalti's lookup API answers for pidx PIDX-1 with these responses, in order. */
function fakeKhalti(string $mode, array ...$lookups): void
{
    $sequence = Http::sequence();
    foreach ($lookups as $lookup) {
        $sequence->push(['pidx' => 'PIDX-1', 'transaction_id' => 'KH-TXN-1', ...$lookup]);
    }

    Http::fake([
        KhaltiGateway::URLS[$mode].'initiate/' => Http::response(['pidx' => 'PIDX-1', 'payment_url' => 'https://pay.khalti.com/?pidx=PIDX-1']),
        KhaltiGateway::URLS[$mode].'lookup/' => $sequence,
    ]);
}

/** A Khalti payment for the student's Rs 5,000 dues, started 20 minutes ago and not confirmed yet. */
function startedKhaltiPayment(Student $student, string $mode, array $attributes = []): FeeOnlinePayment
{
    $online = FeeOnlinePayment::create([
        'student_id' => $student->id, 'gateway' => 'khalti', 'mode' => $mode, 'transaction_uuid' => (string) Str::uuid(),
        'gateway_ref' => 'PIDX-1', 'amount' => 500000, 'fine' => 0, 'status' => 'pending', ...$attributes,
    ]);
    $online->forceFill(['created_at' => now()->subMinutes(20)])->save();

    return $online;
}

function lookUpOnlinePayer(Student $student): void
{
    test()->post('/pay-fees', ['admission_no' => $student->admission_no, 'date_of_birth' => '2015-05-15'])->assertRedirect(route('fees.pay.dues'));
}

it('settles a sandbox payment outside production as a TEST receipt left out of collection totals', function () {
    $student = onlinePayer();
    enableKhalti('sandbox');
    fakeKhalti('sandbox', ['status' => 'Completed', 'total_amount' => 500000]);
    lookUpOnlinePayer($student);
    $this->post('/pay-fees/start/khalti')->assertRedirect('https://pay.khalti.com/?pidx=PIDX-1');
    $online = FeeOnlinePayment::sole();

    $this->get('/pay-fees/return/khalti?pidx=PIDX-1')->assertRedirect(route('fees.pay.receipt', ['uuid' => $online->transaction_uuid]));

    $payment = FeePayment::sole();
    expect($payment->is_test)->toBeTrue()
        ->and($payment->amount)->toBe(500000)
        ->and(FeePayment::counted()->count())->toBe(0);
    $this->get(route('fees.pay.receipt', ['uuid' => $online->transaction_uuid]))->assertOk()->assertSee('TEST PAYMENT');
    $this->actingAs(schoolAdmin())->get('/admin/fees/reports/collection')->assertOk()
        ->assertViewHas('totalCollected', 0)
        ->assertViewHas('testCount', 1)
        ->assertSee($payment->receipt_no);
});

it('shows a TEST MODE banner on the pay pages while a sandbox gateway is offered', function () {
    $student = onlinePayer();
    enableKhalti('sandbox');

    $this->get('/pay-fees')->assertOk()->assertSee('TEST MODE');
    lookUpOnlinePayer($student);
    $this->get('/pay-fees/dues')->assertOk()->assertSee('TEST MODE');
});

it('offers no sandbox gateway on the live site and sends the payer to the school office', function () {
    $student = onlinePayer();
    enableKhalti('sandbox');
    app()->detectEnvironment(fn () => 'production');
    $this->withoutMiddleware(PreventRequestForgery::class); // CSRF is only skipped automatically in the testing environment
    lookUpOnlinePayer($student);

    $this->get('/pay-fees/dues')->assertOk()
        ->assertDontSee('TEST MODE')
        ->assertDontSee(route('fees.pay.start', ['gateway' => 'khalti']))
        ->assertSee('Please visit the school account counter to pay in person.');
    $this->post('/pay-fees/start/khalti')
        ->assertRedirect(route('fees.pay.dues'))
        ->assertSessionHas('error', 'Online payment is temporarily unavailable. Please pay at the school office or try again later.');

    expect(FeeOnlinePayment::count())->toBe(0);
    Http::assertNothingSent();
});

it('never settles a sandbox payment on the live site, even when the gateway reports it completed', function () {
    $student = onlinePayer();
    enableKhalti('sandbox');
    $online = startedKhaltiPayment($student, 'sandbox');
    fakeKhalti('sandbox', ['status' => 'Completed', 'total_amount' => 500000]);
    app()->detectEnvironment(fn () => 'production');

    $this->get('/pay-fees/return/khalti?pidx=PIDX-1')
        ->assertRedirect(route('fees.pay.failed', ['gateway' => 'khalti', 'ref' => $online->transaction_uuid, 'reason' => 'not_completed']));

    expect(FeePayment::count())->toBe(0)
        ->and($online->fresh()->status)->toBe('failed');
    Http::assertNothingSent();
});

it('refuses to settle a sandbox payment in production when asked directly', function () {
    $student = onlinePayer();
    $online = startedKhaltiPayment($student, 'sandbox');
    app()->detectEnvironment(fn () => 'production');

    $payment = app(PaymentService::class)->settleOnline($online, new VerificationResult(VerificationResult::COMPLETED, 500000, 'KH-TXN-1'));

    expect($payment)->toBeNull()
        ->and(FeePayment::count())->toBe(0)
        ->and($online->fresh()->status)->toBe('failed')
        ->and(AuditLog::where('action', 'fee.online.test_refused')->count())->toBe(1);
});

it('keeps the payment pending and tells the payer it is being confirmed while the gateway has no final answer', function (Closure $lookup) {
    $student = onlinePayer();
    enableKhalti('production');
    $online = startedKhaltiPayment($student, 'production');
    Http::fake([KhaltiGateway::URLS['production'].'lookup/' => $lookup]);

    $this->get('/pay-fees/return/khalti?pidx=PIDX-1')->assertRedirect(route('fees.pay.status', ['uuid' => $online->transaction_uuid]));

    expect($online->fresh()->status)->toBe('pending')
        ->and(FeePayment::count())->toBe(0);
    $this->get(route('fees.pay.status', ['uuid' => $online->transaction_uuid]))->assertOk()
        ->assertSee('confirming your payment')
        ->assertDontSee('Payment Unsuccessful');
})->with([
    'gateway says Pending' => fn () => Http::response(['pidx' => 'PIDX-1', 'status' => 'Pending', 'total_amount' => 500000]),
    'gateway unreachable' => fn () => Http::failedConnection(),
]);

it('never downgrades a completed payment when a later gateway answer says otherwise', function () {
    $student = onlinePayer();
    enableKhalti('production');
    $online = startedKhaltiPayment($student, 'production');
    fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 500000], ['status' => 'Expired']);
    $this->get('/pay-fees/return/khalti?pidx=PIDX-1');

    $this->get('/pay-fees/return/khalti?pidx=PIDX-1')->assertRedirect(route('fees.pay.receipt', ['uuid' => $online->transaction_uuid]));

    expect($online->fresh()->status)->toBe('completed')
        ->and(FeePayment::count())->toBe(1);
});

it('flags a payment for admin review instead of settling when the gateway confirms a different amount', function () {
    $student = onlinePayer();
    enableKhalti('production');
    $online = startedKhaltiPayment($student, 'production');
    fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 100]);

    $this->get('/pay-fees/return/khalti?pidx=PIDX-1')->assertRedirect(route('fees.pay.status', ['uuid' => $online->transaction_uuid]));

    expect(FeePayment::count())->toBe(0)
        ->and($online->fresh()->status)->toBe('review')
        ->and($online->fresh()->status_note)->toBe('The gateway confirmed रु 1.00, but रु 5,000.00 was expected. Not settled.')
        ->and(FeeInvoice::sole()->paid)->toBe(0)
        ->and(AuditLog::where('action', 'fee.online.amount_mismatch')->sole()->changes)->toBe(['transaction_uuid' => $online->transaction_uuid, 'expected' => 500000, 'confirmed' => 100]);
    $this->actingAs(schoolAdmin())->get('/admin/fees/receipts')->assertOk()
        ->assertSee('Online payments to check (1)')
        ->assertSee($online->transaction_uuid);
});

describe('fees:reconcile-online', function () {
    it('settles a pending payment the gateway has since confirmed, once', function () {
        $student = onlinePayer();
        enableKhalti('production');
        $online = startedKhaltiPayment($student, 'production');
        fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 500000]);

        $this->artisan('fees:reconcile-online')->expectsOutputToContain('settled: 1')->assertSuccessful();
        $this->artisan('fees:reconcile-online')->assertSuccessful();

        expect($online->fresh()->status)->toBe('completed')
            ->and(FeePayment::sole()->amount)->toBe(500000)
            ->and(FeeInvoice::sole()->status)->toBe(InvoiceStatus::Paid);
        Http::assertSentCount(1);
    });

    it('re-checks payments that failed in the last 48 hours but not older ones or fresh ones', function () {
        $student = onlinePayer();
        enableKhalti('production');
        $recent = startedKhaltiPayment($student, 'production', ['status' => 'failed']);
        $old = startedKhaltiPayment($student, 'production', ['status' => 'failed', 'gateway_ref' => 'PIDX-OLD']);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        $fresh = startedKhaltiPayment($student, 'production', ['gateway_ref' => 'PIDX-NEW']);
        $fresh->forceFill(['created_at' => now()->subMinutes(2)])->save();
        fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 500000]);

        $this->artisan('fees:reconcile-online')->assertSuccessful();

        expect($recent->fresh()->status)->toBe('completed')
            ->and($old->fresh()->status)->toBe('failed')
            ->and($fresh->fresh()->status)->toBe('pending');
        Http::assertSentCount(1);
    });

    it('can be widened once to catch up older failed payments', function () {
        $student = onlinePayer();
        enableKhalti('production');
        $old = startedKhaltiPayment($student, 'production', ['status' => 'failed']);
        $old->forceFill(['created_at' => now()->subDays(3)])->save();
        fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 500000]);

        $this->artisan('fees:reconcile-online', ['--failed-hours' => 24 * 7])->assertSuccessful();

        expect($old->fresh()->status)->toBe('completed')
            ->and(FeePayment::sole()->amount)->toBe(500000);
    });
});

/** onlinePayer() plus a newer Rs 3,000 invoice (Poush), so the payer can choose what to pay. */
function payerWithTwoMonths(): Student
{
    $student = onlinePayer();
    FeeInvoice::create([
        'student_id' => $student->id, 'enrollment_id' => $student->currentEnrollment->id, 'academic_year_id' => $student->currentEnrollment->academic_year_id,
        'invoice_no' => 'INV-2', 'bs_year' => 2083, 'bs_month' => 9, 'issued_on' => '2026-12-16', 'due_on' => '2027-02-15',
        'subtotal' => 300000, 'discount' => 0, 'amount' => 300000, 'fine' => 0, 'paid' => 0, 'status' => InvoiceStatus::Unpaid,
    ]);

    return $student;
}

it('starts an online payment for the oldest months the payer ticked', function () {
    $student = payerWithTwoMonths();
    enableKhalti('sandbox');
    fakeKhalti('sandbox');
    lookUpOnlinePayer($student);
    $oldest = FeeInvoice::where('invoice_no', 'INV-1')->sole();

    $this->post('/pay-fees/start/khalti', ['pay' => 'months', 'invoices' => [$oldest->id]])->assertRedirect('https://pay.khalti.com/?pidx=PIDX-1');

    expect(FeeOnlinePayment::sole()->amount)->toBe(500000);
});

it('refuses ticked months that skip an older unpaid month', function () {
    $student = payerWithTwoMonths();
    enableKhalti('sandbox');
    fakeKhalti('sandbox');
    lookUpOnlinePayer($student);
    $newer = FeeInvoice::where('invoice_no', 'INV-2')->sole();

    $this->post('/pay-fees/start/khalti', ['pay' => 'months', 'invoices' => [$newer->id]])
        ->assertSessionHasErrors(['invoices' => 'Choose the months to pay starting from the oldest: fees are always paid oldest first.']);

    expect(FeeOnlinePayment::count())->toBe(0);
    Http::assertNothingSent();
});

it('refuses an amount below the oldest month\'s due', function () {
    $student = payerWithTwoMonths();
    enableKhalti('sandbox');
    fakeKhalti('sandbox');
    lookUpOnlinePayer($student);

    $this->post('/pay-fees/start/khalti', ['pay' => 'amount', 'amount' => '4999'])
        ->assertSessionHasErrors(['amount' => 'Enter an amount from रु 5,000.00 to रु 8,000.00.']);

    expect(FeeOnlinePayment::count())->toBe(0);
});

it('accepts an amount from the school\'s own minimum and pays the oldest month first', function () {
    $student = payerWithTwoMonths();
    enableKhalti('sandbox');
    app(FeeSettings::class)->save(['fees_online_minimum' => '100000']);
    fakeKhalti('sandbox', ['status' => 'Completed', 'total_amount' => 150000]);
    lookUpOnlinePayer($student);

    $this->post('/pay-fees/start/khalti', ['pay' => 'amount', 'amount' => '1500'])->assertRedirect('https://pay.khalti.com/?pidx=PIDX-1');
    $this->get('/pay-fees/return/khalti?pidx=PIDX-1')->assertRedirect();

    expect(FeeOnlinePayment::sole()->amount)->toBe(150000)
        ->and(FeeInvoice::where('invoice_no', 'INV-1')->sole())->paid->toBe(150000)->status->toBe(InvoiceStatus::Partial)
        ->and(FeeInvoice::where('invoice_no', 'INV-2')->sole()->paid)->toBe(0);
});

/** A live Khalti payment of Rs 5,000 the gateway confirmed for Rs 4,500 instead (status "review"). */
function paymentUnderReview(Student $student): FeeOnlinePayment
{
    enableKhalti('production');

    return startedKhaltiPayment($student, 'production', ['status' => 'review', 'status_note' => 'The gateway confirmed रु 4,500.00, but रु 5,000.00 was expected. Not settled.']);
}

describe('online payments to check: admin actions', function () {
    it('settles a payment under review for the amount the gateway confirmed, after the admin types it', function () {
        $online = paymentUnderReview(onlinePayer());
        fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 450000]);

        $response = $this->actingAs(schoolAdmin())->post(route('admin.fees.online.settle', $online), ['confirmed_amount' => '4500', 'note' => 'Seen in the Khalti merchant account']);

        $receipt = FeePayment::sole();
        $response->assertRedirect(route('admin.fees.receipts.show', $receipt))->assertSessionHas('success', "Receipt {$receipt->receipt_no} issued for रु 4,500.00.");
        expect($receipt)->amount->toBe(450000)->fee_online_payment_id->toBe($online->id)->received_by->toBeNull()
            ->and($online->fresh()->status)->toBe('completed')
            ->and(FeeInvoice::sole())->paid->toBe(450000)->status->toBe(InvoiceStatus::Partial)
            ->and(AuditLog::where('action', 'fee.online.settled_by_admin')->sole()->changes)->toMatchArray([
                'expected' => 500000, 'confirmed' => 450000, 'receipt_no' => $receipt->receipt_no, 'note' => 'Seen in the Khalti merchant account',
            ]);
    });

    it('refuses to settle when the typed amount is not what the gateway confirms', function () {
        $online = paymentUnderReview(onlinePayer());
        fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 450000]);

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.settle', $online), ['confirmed_amount' => '5000', 'note' => 'Parent says they paid in full'])
            ->assertSessionHas('error', 'The gateway confirms रु 4,500.00, not the रु 5,000.00 you entered.');

        expect(FeePayment::count())->toBe(0)->and($online->fresh()->status)->toBe('review');
    });

    it('refuses to settle when the gateway no longer confirms the payment', function () {
        $online = paymentUnderReview(onlinePayer());
        fakeKhalti('production', ['status' => 'Refunded', 'total_amount' => 450000]);

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.settle', $online), ['confirmed_amount' => '4500', 'note' => 'Seen in the Khalti merchant account'])
            ->assertSessionHas('error', 'The gateway does not confirm this payment now, so it cannot be settled. Check it again later or mark it failed.');

        expect(FeePayment::count())->toBe(0)->and($online->fresh()->status)->toBe('review');
    });

    it('asks for the confirmed amount and a note before settling', function () {
        $online = paymentUnderReview(onlinePayer());

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.settle', $online), [])
            ->assertSessionHasErrorsIn('online'.$online->id, [
                'confirmed_amount' => 'Enter the amount the gateway confirmed.',
                'note' => 'Say what you checked, e.g. the transaction in the merchant account.',
            ]);

        expect(FeePayment::count())->toBe(0);
        Http::assertNothingSent();
    });

    it('checks a payment again and settles it once the gateway confirms the expected amount', function (string $status) {
        enableKhalti('production');
        $online = startedKhaltiPayment(onlinePayer(), 'production', ['status' => $status]);
        $online->forceFill(['created_at' => now()->subDays(2)])->save();
        fakeKhalti('production', ['status' => 'Completed', 'total_amount' => 500000]);

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.recheck', $online))
            ->assertSessionHas('success', 'The gateway confirmed the payment: a receipt was issued.');

        expect($online->fresh()->status)->toBe('completed')
            ->and(FeePayment::sole()->amount)->toBe(500000)
            ->and(AuditLog::where('action', 'fee.online.rechecked')->sole()->changes)->toMatchArray(['from' => $status, 'to' => 'completed']);
    })->with(['under review' => 'review', 'unconfirmed after a day' => 'pending']);

    it('keeps a payment under review when the gateway still has no confirmation of it', function () {
        $online = paymentUnderReview(onlinePayer());
        fakeKhalti('production', ['status' => 'Pending']);

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.recheck', $online))->assertSessionHas('info');

        expect($online->fresh())->status->toBe('review')->status_note->toBe('Checked again: the gateway now answers "pending". Still under review.')
            ->and(FeePayment::count())->toBe(0);
    });

    it('refuses to check again a payment that is no longer waiting', function () {
        enableKhalti('production');
        $online = startedKhaltiPayment(onlinePayer(), 'production', ['status' => 'completed']);

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.recheck', $online))
            ->assertSessionHas('error', 'This payment is no longer waiting to be checked.');

        Http::assertNothingSent();
        expect(AuditLog::where('action', 'fee.online.rechecked')->exists())->toBeFalse();
    });

    it('marks a payment failed with the admin\'s reason, audited', function () {
        $online = paymentUnderReview(onlinePayer());

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.fail', $online), ['note' => 'Refunded to the parent by Khalti'])
            ->assertSessionHas('success', "Online payment {$online->transaction_uuid} marked failed.");

        expect($online->fresh())->status->toBe('failed')->status_note->toBe('Marked failed by a school admin: Refunded to the parent by Khalti')
            ->and(AuditLog::where('action', 'fee.online.marked_failed')->sole()->changes)->toMatchArray(['from' => 'review', 'note' => 'Refunded to the parent by Khalti']);
    });

    it('asks for a reason before marking a payment failed', function () {
        $online = paymentUnderReview(onlinePayer());

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.fail', $online), ['note' => ''])
            ->assertSessionHasErrorsIn('online'.$online->id, ['note' => 'Say why this payment is marked failed.']);

        expect($online->fresh()->status)->toBe('review');
    });

    it('shows accountants the payments to check without letting them act', function () {
        $online = paymentUnderReview(onlinePayer());
        $accountant = accountant();

        $this->actingAs($accountant)->get(route('admin.fees.receipts.index'))->assertOk()
            ->assertSee($online->transaction_uuid)
            ->assertDontSee('Check again now');
        $this->actingAs(schoolAdmin())->get(route('admin.fees.receipts.index'))->assertSee('Check again now');
        $this->actingAs($accountant)->post(route('admin.fees.online.fail', $online), ['note' => 'Looks wrong to me'])->assertForbidden();

        expect($online->fresh()->status)->toBe('review');
    });

    it('does not find another school\'s online payment', function () {
        $online = paymentUnderReview(onlinePayer());
        $everest = $this->makeSchool('everest');
        app(ModuleManager::class)->override($everest, 'fees', true);
        $this->actAsSchool($everest);

        $this->actingAs(schoolAdmin())->post(route('admin.fees.online.fail', $online), ['note' => 'Not ours at all'])->assertNotFound();

        $this->actAsSchool($this->school);
        expect($online->fresh()->status)->toBe('review');
    });
});
