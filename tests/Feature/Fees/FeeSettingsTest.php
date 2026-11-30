<?php

use App\Enums\Fees\ReceiptPaper;
use App\Models\AuditLog;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;
use App\Services\SettingsService;

beforeEach(function () {
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** The settings form as submitted for a school that has never changed anything (no gateway changes). */
function feeSettingsForm(array $overrides = []): array
{
    return [
        'fees_due_day' => 15, 'fees_late_fine' => '0', 'fees_fine_grace_days' => 0,
        'fees_esewa_mode' => 'sandbox', 'fees_esewa_merchant_code' => '', 'fees_esewa_secret_key' => '',
        'fees_khalti_mode' => 'sandbox', 'fees_khalti_secret_key' => '',
        ...$overrides,
    ];
}

it('asks for the current password before changing a gateway credential or mode', function (array $change) {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm($change))
        ->assertSessionHasErrors(['current_password' => "Enter your current password to change a payment gateway's mode, merchant code or secret key."]);

    $settings = app(FeeSettings::class);
    expect($settings->get('fees_esewa_merchant_code'))->toBeNull()
        ->and($settings->hasSecret('fees_esewa_secret_key'))->toBeFalse()
        ->and($settings->hasSecret('fees_khalti_secret_key'))->toBeFalse()
        ->and($settings->mode('esewa'))->toBe('sandbox')
        ->and($settings->mode('khalti'))->toBe('sandbox')
        ->and(AuditLog::where('action', 'like', 'fee.settings.%')->count())->toBe(0);
})->with([
    'eSewa merchant code' => [['fees_esewa_merchant_code' => 'ATTACKER-MERCHANT']],
    'eSewa secret key' => [['fees_esewa_secret_key' => 'attacker-secret']],
    'eSewa mode' => [['fees_esewa_mode' => 'production']],
    'Khalti secret key' => [['fees_khalti_secret_key' => 'attacker-secret']],
    'Khalti mode' => [['fees_khalti_mode' => 'production']],
]);

it('never flashes gateway secret keys into the session when the form fails validation', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm([
        'fees_esewa_secret_key' => 'typed-esewa-secret', 'fees_khalti_secret_key' => 'typed-khalti-secret',
    ]))->assertSessionHasErrors('current_password');

    expect(session()->getOldInput())->not->toHaveKeys(['fees_esewa_secret_key', 'fees_khalti_secret_key'])
        ->and(session()->getOldInput('fees_due_day'))->toBe(15);
});

it('rejects a wrong current password', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm(['fees_esewa_merchant_code' => 'NEW-CODE', 'current_password' => 'not-my-password']))
        ->assertSessionHasErrors(['current_password' => 'The password is incorrect.']);

    expect(app(FeeSettings::class)->get('fees_esewa_merchant_code'))->toBeNull();
});

it('saves gateway changes with the current password and audits which fields changed, never their values', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm([
        'fees_esewa_enabled' => 1, 'fees_esewa_mode' => 'production', 'fees_esewa_merchant_code' => 'SCHOOL-MERCHANT',
        'fees_esewa_secret_key' => 'real-esewa-secret', 'current_password' => 'password',
    ]))->assertRedirect(route('admin.fees.settings.edit'));

    $settings = app(FeeSettings::class);
    $audit = AuditLog::where('action', 'fee.settings.gateway_changed')->sole();
    expect($settings->get('fees_esewa_merchant_code'))->toBe('SCHOOL-MERCHANT')
        ->and($settings->secret('fees_esewa_secret_key'))->toBe('real-esewa-secret')
        ->and($audit->changes)->toBe(['fields' => ['fees_esewa_enabled', 'fees_esewa_mode', 'fees_esewa_merchant_code', 'fees_esewa_secret_key']])
        ->and(json_encode($audit->getRawOriginal()))->not->toContain('SCHOOL-MERCHANT')->not->toContain('real-esewa-secret');
});

it('saves billing rules and gateway on/off switches without asking for the password', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm(['fees_due_day' => 20, 'fees_khalti_enabled' => 1]))
        ->assertRedirect(route('admin.fees.settings.edit'))
        ->assertSessionHasNoErrors();

    expect(app(FeeSettings::class)->dueDay())->toBe(20)
        ->and(app(FeeSettings::class)->enabled('khalti'))->toBeTrue()
        ->and(AuditLog::where('action', 'fee.settings.gateway_changed')->sole()->changes)->toBe(['fields' => ['fees_khalti_enabled']]);
});

it('does not treat re-sending the stored secret as a change', function () {
    app(FeeSettings::class)->save(['fees_khalti_secret_key' => 'stored-secret']);
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm(['fees_khalti_secret_key' => 'stored-secret']))
        ->assertSessionHasNoErrors();

    expect(AuditLog::where('action', 'fee.settings.gateway_changed')->count())->toBe(0);
});

it('shows a TEST MODE banner while a switched-on gateway is in sandbox, and no test merchant suggestion', function () {
    app(FeeSettings::class)->save(['fees_esewa_enabled' => '1', 'fees_esewa_mode' => 'sandbox']);

    $this->actingAs(schoolAdmin())->get('/admin/fees/settings')->assertOk()
        ->assertSee('TEST MODE: eSewa')
        ->assertDontSee('EPAYTEST');
});

it('shows no TEST MODE banner when the switched-on gateways are live', function () {
    app(FeeSettings::class)->save(['fees_esewa_enabled' => '1', 'fees_esewa_mode' => 'production']);

    $this->actingAs(schoolAdmin())->get('/admin/fees/settings')->assertOk()->assertDontSee('TEST MODE');
});

it('saves the receipt paper, the online minimum and the library fine per day', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm(['fees_receipt_paper' => 'thermal', 'fees_online_minimum' => '1000', 'fees_library_fine_per_day' => '10']))
        ->assertRedirect(route('admin.fees.settings.edit'))
        ->assertSessionHasNoErrors();

    $settings = app(FeeSettings::class);
    expect($settings->receiptPaper())->toBe(ReceiptPaper::Thermal)
        ->and($settings->onlineMinimum())->toBe(100000)
        ->and($settings->libraryFinePerDay())->toBe(1000);
});

it('shows the stored late fine as plain rupees, so saving the form unchanged keeps it', function () {
    app(FeeSettings::class)->save(['fees_late_fine' => '10000']);
    $this->actingAs(schoolAdmin());

    $this->get('/admin/fees/settings')->assertOk()->assertSee('value="100.00"', false);
    $this->put('/admin/fees/settings', feeSettingsForm(['fees_late_fine' => '100.00']))->assertSessionHasNoErrors();

    expect(app(FeeSettings::class)->lateFine())->toBe(10000);
});

it('keeps the library fine the school set before it moved to fee settings', function () {
    app(SettingsService::class)->set(['library_fine_per_day' => '7.5']);

    expect(app(FeeSettings::class)->libraryFinePerDay())->toBe(750);
});

it('asks admin approval for cheques but not QR payments, and caps library fines at Rs 500, until the school changes it', function () {
    $settings = app(FeeSettings::class);
    expect($settings->chequeRequiresApproval())->toBeTrue()
        ->and($settings->qrRequiresApproval())->toBeFalse()
        ->and($settings->libraryFineMaximum())->toBe(50000);

    $this->actingAs(schoolAdmin())->get('/admin/fees/settings')->assertOk()
        ->assertSee('name="fees_cheque_requires_approval" value="1" checked', false)
        ->assertSee('id="fees_library_fine_maximum" name="fees_library_fine_maximum" value="500.00"', false);
});

it('saves the cheque and QR approval switches and the largest library fine, audited', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm(['fees_qr_requires_approval' => '1', 'fees_library_fine_maximum' => '250']))
        ->assertSessionHasNoErrors();

    $settings = app(FeeSettings::class);
    expect($settings->chequeRequiresApproval())->toBeFalse()
        ->and($settings->qrRequiresApproval())->toBeTrue()
        ->and($settings->libraryFineMaximum())->toBe(25000)
        ->and(AuditLog::where('action', 'fee.settings.updated')->sole()->changes)
        ->toMatchArray(['cheque_requires_approval' => false, 'qr_requires_approval' => true, 'fees_library_fine_maximum' => '25000']);
});

it('refuses a largest library fine that is not an amount in rupees', function () {
    $this->actingAs(schoolAdmin());

    $this->put('/admin/fees/settings', feeSettingsForm(['fees_library_fine_maximum' => 'five hundred']))
        ->assertSessionHasErrors(['fees_library_fine_maximum' => 'Enter the largest library fine in rupees, e.g. 500, or leave it empty.']);

    expect(app(FeeSettings::class)->libraryFineMaximum())->toBe(50000);
});
