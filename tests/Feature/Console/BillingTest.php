<?php

use App\Enums\SchoolStatus;
use App\Mail\SchoolAccountNotice;
use App\Models\SchoolInvoice;
use App\Services\SettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

afterEach(fn () => Carbon::setTestNow());

it('reminds before a trial ends, then suspends after the grace period, and paying brings it back', function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-23');
    $this->school->update(['status' => SchoolStatus::Trial, 'trial_ends_at' => '2026-11-30', 'contact_email' => 'office@test.np']);
    schoolAdmin(['email' => 'head@test.np']);

    $this->artisan('schools:check-trials')->assertSuccessful();
    Mail::assertSent(SchoolAccountNotice::class, fn ($m) => $m->kind === 'trial_ending' && $m->daysLeft === 7 && $m->hasTo('head@test.np'));
    Mail::assertSent(SchoolAccountNotice::class, fn ($m) => $m->kind === 'trial_ending' && $m->hasTo('office@test.np'));
    expect($this->school->fresh()->isAccessible())->toBeTrue();

    Carbon::setTestNow('2026-12-05'); // trial over, still in grace
    expect($this->school->fresh()->isAccessible())->toBeTrue();

    Carbon::setTestNow('2026-12-08'); // grace over
    $this->artisan('schools:check-trials')->assertSuccessful();
    $school = $this->school->fresh();
    expect($school->status)->toBe(SchoolStatus::Suspended)->and($school->suspension_reason)->toBe('trial_expired');
    $this->actAsSchool($school);
    $this->get('/')->assertStatus(503);

    // Platform owner invoices and records payment → school is active again.
    $this->actAsConsole();
    $owner = platformOwner();
    $this->actingAs($owner)->post("/schools/{$school->id}/invoices", [
        'description' => 'Premium plan subscription', 'period_start' => '2026-12-08', 'period_end' => '2027-12-07', 'amount_rupees' => 25000, 'due_on' => '2026-12-20',
    ])->assertRedirect();
    $invoice = SchoolInvoice::sole();
    expect($invoice->amount)->toBe(2500000)->and($invoice->invoice_no)->toStartWith('SUB-');

    $this->actingAs($owner)->post("/schools/{$school->id}/invoices/{$invoice->id}/pay", ['payment_method' => 'esewa', 'reference' => 'TXN123', 'paid_on' => '2026-12-08'])->assertRedirect();
    expect($school->fresh()->status)->toBe(SchoolStatus::Active)->and($invoice->fresh()->status)->toBe('paid');

    $this->actingAs($owner)->get("/schools/{$school->id}/invoices/{$invoice->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('sends trial notices to each admin in their own language and to the school\'s address in its default language', function () {
    Mail::fake();
    Carbon::setTestNow('2026-11-23');
    $this->school->update(['status' => SchoolStatus::Trial, 'trial_ends_at' => '2026-11-30', 'contact_email' => 'office@test.np']);
    app(SettingsService::class)->set(['site_locale' => 'ne']);
    schoolAdmin(['email' => 'head@test.np', 'locale' => 'en']);
    schoolAdmin(['email' => 'office@test.np', 'locale' => 'en']); // the contact address is also an admin's: one email

    $this->artisan('schools:check-trials')->assertSuccessful();

    Mail::assertSent(SchoolAccountNotice::class, 2);
    Mail::assertSent(SchoolAccountNotice::class, fn ($m) => $m->hasTo('head@test.np') && $m->locale === 'en');
    Mail::assertSent(SchoolAccountNotice::class, fn ($m) => $m->hasTo('office@test.np') && $m->locale === 'en');

    $this->school->update(['contact_email' => 'accounts@test.np']);
    Carbon::setTestNow('2026-11-29');
    Mail::fake();
    $this->artisan('schools:check-trials')->assertSuccessful();

    Mail::assertSent(SchoolAccountNotice::class, fn ($m) => $m->hasTo('accounts@test.np') && $m->locale === 'ne' && ! $m->hasTo('head@test.np'));
});

it('shows a school admin their trial and invoices, but not other schools\' invoices', function () {
    $this->school->update(['status' => SchoolStatus::Trial, 'trial_ends_at' => now()->addDays(5)]);
    $other = $this->makeSchool('other');
    $theirs = SchoolInvoice::create(['school_id' => $other->id, 'invoice_no' => 'SUB-X-1', 'description' => 'x', 'period_start' => today(), 'period_end' => today(), 'amount' => 100, 'issued_on' => today(), 'due_on' => today()]);
    $admin = schoolAdmin();

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('Your free trial ends in');
    $this->actingAs($admin)->get(route('admin.subscription'))->assertOk()->assertSee('Trial ends in');
    $this->actingAs($admin)->get(route('admin.subscription.pdf', $theirs))->assertNotFound();
    $this->actingAs(teacher())->get(route('admin.subscription'))->assertForbidden();
});
