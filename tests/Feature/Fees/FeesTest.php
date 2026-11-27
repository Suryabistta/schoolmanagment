<?php

use App\Enums\Fees\FeeFrequency;
use App\Enums\Fees\InvoiceStatus;
use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeDiscount;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Fees\FeeStructure;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->asha = makeStudent('Asha', $this->s['g5a'], $this->s['year'], 1, ['date_of_birth' => '2015-05-15']);
    $this->bimal = makeStudent('Bimal', $this->s['g6a'], $this->s['year'], 2, ['date_of_birth' => '2014-08-20']);

    // Ensure fees module is active for the school
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

it('allows accountant and school admin to access fee management, but blocks teachers and editors', function () {
    $this->actingAs(accountant());
    $this->get('/admin/fees')->assertOk()->assertSee('Fee Collection');
    $this->get('/admin/fees/heads')->assertOk();
    $this->get('/admin/fees/invoices')->assertOk();

    $this->actingAs(schoolAdmin());
    $this->get('/admin/fees')->assertOk();
    $this->get('/admin/fees/settings')->assertOk()->assertSee('Fee &amp; Gateway Settings', false);

    // Accountants cannot access admin-only settings
    $this->actingAs(accountant());
    $this->get('/admin/fees/settings')->assertForbidden();

    // Teachers and editors cannot access fee module
    $this->actingAs(teacher());
    $this->get('/admin/fees')->assertForbidden();

    $this->actingAs(editor());
    $this->get('/admin/fees')->assertForbidden();
});

it('returns 404 when fees module is disabled', function () {
    app(ModuleManager::class)->override($this->school, 'fees', false);

    $this->actingAs(schoolAdmin());
    $this->get('/admin/fees')->assertNotFound();
    $this->get('/pay-fees')->assertNotFound();
});

it('creates, edits and deletes fee heads', function () {
    $this->actingAs(accountant());

    $this->post('/admin/fees/heads', [
        'name' => 'Monthly Tuition Fee',
        'frequency' => FeeFrequency::Monthly->value,
        'is_active' => 1,
        'sort_order' => 1,
    ])->assertRedirect(route('admin.fees.heads.index'));

    $head = FeeHead::where('name', 'Monthly Tuition Fee')->first();
    expect($head)->not->toBeNull()
        ->and($head->frequency)->toBe(FeeFrequency::Monthly)
        ->and($head->is_active)->toBeTrue();

    // Update
    $this->put("/admin/fees/heads/{$head->id}", [
        'name' => 'Monthly Tuition (Revised)',
        'frequency' => FeeFrequency::Monthly->value,
        'is_active' => 1,
        'sort_order' => 2,
    ])->assertRedirect(route('admin.fees.heads.index'));

    expect($head->fresh()->name)->toBe('Monthly Tuition (Revised)');

    // Delete
    $this->delete("/admin/fees/heads/{$head->id}")->assertRedirect(route('admin.fees.heads.index'));
    expect(FeeHead::count())->toBe(0);
});

it('saves fee structures for an academic year', function () {
    $head = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/structures', [
        'academic_year_id' => $this->s['year']->id,
        'amounts' => [
            $this->s['g5']->id => [$head->id => '2500'],
            $this->s['g6']->id => [$head->id => '3000.50'],
        ],
    ])->assertRedirect();

    $s5 = FeeStructure::where(['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id])->first();
    $s6 = FeeStructure::where(['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g6']->id])->first();

    expect($s5->amount)->toBe(250000) // paisa
        ->and($s6->amount)->toBe(300050);
});

it('manages student discounts and scholarships', function () {
    $this->actingAs(accountant());

    $this->post('/admin/fees/discounts', [
        'admission_no' => $this->asha->admission_no,
        'academic_year_id' => $this->s['year']->id,
        'kind' => 'discount',
        'type' => 'percent',
        'value' => '20',
        'reason' => 'Sibling discount',
    ])->assertRedirect();

    $discount = FeeDiscount::where('student_id', $this->asha->id)->first();
    expect($discount)->not->toBeNull()
        ->and($discount->type)->toBe('percent')
        ->and($discount->value)->toBe(20);

    // Delete discount
    $this->delete("/admin/fees/discounts/{$discount->id}")->assertRedirect();
    expect(FeeDiscount::count())->toBe(0);
});

it('generates monthly fee invoices for active students', function () {
    $head = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeStructure::create([
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'fee_head_id' => $head->id,
        'amount' => 200000, // Rs 2000
    ]);

    $this->actingAs(schoolAdmin());

    $this->post('/admin/fees/invoices/generate', [
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'bs_year' => 2083,
        'bs_month' => 1,
        'due_day' => 15,
    ])->assertRedirect();

    $invoice = FeeInvoice::where('student_id', $this->asha->id)->first();
    expect($invoice)->not->toBeNull()
        ->and($invoice->amount)->toBe(200000)
        ->and($invoice->status)->toBe(InvoiceStatus::Unpaid);
});

it('collects fees at the counter and issues numbered receipts', function () {
    $head = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeStructure::create([
        'academic_year_id' => $this->s['year']->id,
        'school_class_id' => $this->s['g5']->id,
        'fee_head_id' => $head->id,
        'amount' => 150000,
    ]);

    // Generate invoice
    $this->actingAs(schoolAdmin())->post('/admin/fees/invoices/generate', [
        'academic_year_id' => $this->s['year']->id,
        'bs_year' => 2083,
        'bs_month' => 2,
        'due_day' => 15,
    ]);

    $invoice = FeeInvoice::where('student_id', $this->asha->id)->first();
    expect($invoice)->not->toBeNull();

    // Accountant collects payment
    $accountant = accountant();
    $this->actingAs($accountant);

    $this->post("/admin/fees/collect/{$this->asha->id}", [
        'amount' => '1500',
        'tendered' => '2000',
        'method' => 'cash',
        'paid_on' => today()->format('Y-m-d'),
    ])->assertRedirect();

    $payment = FeePayment::where('student_id', $this->asha->id)->first();
    expect($payment)->not->toBeNull()
        ->and($payment->amount)->toBe(150000)
        ->and($payment->method)->toBe(PaymentMethod::Cash)
        ->and($payment->tendered)->toBe(200000)
        ->and($payment->change())->toBe(50000)
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->fresh()->paid)->toBe(150000);
});

it('allows school admin to cancel receipts and reverts invoice paid amount', function () {
    $head = FeeHead::create(['name' => 'Tuition', 'frequency' => FeeFrequency::Monthly, 'is_active' => true]);
    FeeStructure::create(['academic_year_id' => $this->s['year']->id, 'school_class_id' => $this->s['g5']->id, 'fee_head_id' => $head->id, 'amount' => 100000]);

    $this->actingAs(schoolAdmin())->post('/admin/fees/invoices/generate', [
        'academic_year_id' => $this->s['year']->id, 'bs_year' => 2083, 'bs_month' => 3, 'due_day' => 15,
    ]);

    $this->post("/admin/fees/collect/{$this->asha->id}", [
        'amount' => '1000', 'method' => 'cash', 'paid_on' => today()->format('Y-m-d'),
    ]);

    $payment = FeePayment::where('student_id', $this->asha->id)->first();
    $invoice = FeeInvoice::where('student_id', $this->asha->id)->first();
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);

    // Cancel receipt
    $this->post("/admin/fees/receipts/{$payment->id}/cancel", [
        'reason' => 'Collected in error, paid wrong admission',
    ])->assertRedirect();

    expect($payment->fresh()->status)->toBe('cancelled')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($invoice->fresh()->paid)->toBe(0);
});

it('handles dues, collection, cash-book reports and daily hand-over', function () {
    $admin = schoolAdmin();
    $acc = accountant();

    $this->actingAs($acc);
    $this->get('/admin/fees/reports/dues')->assertOk();
    $this->get('/admin/fees/reports/collection')->assertOk();
    $this->get('/admin/fees/reports/cash-book')->assertOk();

    // Hand-over requires administer-fees (admin only)
    $this->post('/admin/fees/reports/cash-book/hand-over', [
        'user_id' => $acc->id,
        'closed_on' => today()->format('Y-m-d'),
        'note' => 'All cash handed to principal',
    ])->assertForbidden();

    $this->actingAs($admin);
    $this->post('/admin/fees/reports/cash-book/hand-over', [
        'user_id' => $acc->id,
        'closed_on' => today()->format('Y-m-d'),
        'note' => 'All cash handed to principal',
    ])->assertRedirect();
});

it('updates fee and gateway settings securely with encryption', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', [
        'fees_due_day' => 20,
        'fees_late_fine' => '100',
        'fees_fine_grace_days' => 5,
        'fees_bank_requires_approval' => 1,
        'fees_esewa_enabled' => 1,
        'fees_esewa_mode' => 'sandbox',
        'fees_esewa_merchant_code' => 'EPAYTEST',
        'fees_esewa_secret_key' => 'secret_esewa_key_123',
        'fees_khalti_enabled' => 1,
        'fees_khalti_mode' => 'sandbox',
        'fees_khalti_secret_key' => 'secret_khalti_key_456',
        'current_password' => 'password',
    ])->assertRedirect(route('admin.fees.settings.edit'));

    $settings = app(FeeSettings::class);
    expect($settings->dueDay())->toBe(20)
        ->and($settings->lateFine())->toBe(10000)
        ->and($settings->graceDays())->toBe(5)
        ->and($settings->bankRequiresApproval())->toBeTrue()
        ->and($settings->enabled('esewa'))->toBeTrue()
        ->and($settings->secret('fees_esewa_secret_key'))->toBe('secret_esewa_key_123')
        ->and($settings->secret('fees_khalti_secret_key'))->toBe('secret_khalti_key_456');
});

it('handles public fee lookup, dues viewing, and session forget', function () {
    // Guest searches for student
    $this->get('/pay-fees')->assertOk()->assertSee('Pay School Fees Online');

    // Wrong DOB: the same generic message as an unknown admission number
    $this->post('/pay-fees', [
        'admission_no' => $this->asha->admission_no,
        'date_of_birth' => '2010-01-01',
    ])->assertSessionHasErrors(['admission_no' => 'We could not find a student with these details. Check the admission number and the date of birth or guardian phone.']);

    // Correct DOB
    $this->post('/pay-fees', [
        'admission_no' => $this->asha->admission_no,
        'date_of_birth' => '2015-05-15',
    ])->assertRedirect(route('fees.pay.dues'));

    // Check dues page
    $this->get('/pay-fees/dues')->assertOk()->assertSee($this->asha->first_name);

    // Forget session
    $this->post('/pay-fees/forget')->assertRedirect(route('fees.pay.show'));
    expect(session('fee_student_id'))->toBeNull();
});

it('searches the discount list by student or reason', function () {
    foreach ([[$this->asha, 'Two siblings enrolled'], [$this->bimal, 'District topper']] as [$student, $reason]) {
        FeeDiscount::create(['student_id' => $student->id, 'academic_year_id' => $this->s['year']->id, 'kind' => 'discount', 'type' => 'percent', 'value' => 10, 'reason' => $reason]);
    }
    $this->actingAs(accountant());

    $this->get('/admin/fees/discounts?q=Bimal')->assertOk()->assertSee('District topper')->assertDontSee('Two siblings enrolled');
    $this->get('/admin/fees/discounts?q=siblings')->assertOk()->assertSee('Two siblings enrolled')->assertDontSee('District topper');
});
