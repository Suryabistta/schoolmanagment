<?php

use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\SettingsService;
use App\Services\Sms\SmsService;
use App\Services\Sms\SmsSettings;
use App\Tenancy\SchoolScope;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

function saveSmsSettings(array $values = []): void
{
    test()->put(route('admin.messaging.settings.update'), [
        'sms_gateway' => 'sparrow', 'sparrow_identity' => 'TheSchool', 'sms_absence_enabled' => 1, ...$values,
    ])->assertRedirect(route('admin.messaging.settings'));
}

it('stores gateway tokens encrypted and never sends them back to the browser', function () {
    $this->actingAs(schoolAdmin());

    saveSmsSettings(['sparrow_token' => 'sparrow-secret-123', 'aakash_auth_token' => 'aakash-secret-456']);

    $stored = Setting::pluck('value', 'key');
    expect($stored['sparrow_token'])->not->toBe('sparrow-secret-123')
        ->and(Crypt::decryptString($stored['sparrow_token']))->toBe('sparrow-secret-123')
        ->and(Crypt::decryptString($stored['aakash_auth_token']))->toBe('aakash-secret-456');

    $this->get(route('admin.messaging.settings'))
        ->assertOk()
        ->assertDontSee('sparrow-secret-123')
        ->assertDontSee('aakash-secret-456')
        ->assertDontSee($stored['sparrow_token'])
        ->assertSee('leave blank to keep the saved token');
});

it('keeps the saved token when the field is left blank', function () {
    $this->actingAs(schoolAdmin());
    saveSmsSettings(['sparrow_token' => 'sparrow-secret-123']);

    saveSmsSettings(['sparrow_token' => '', 'sparrow_identity' => 'NewName']);

    expect(app(SmsSettings::class)->secret('sparrow_token'))->toBe('sparrow-secret-123')
        ->and(setting('sparrow_identity'))->toBe('NewName');
});

it('records which settings changed in the audit log, never the token', function () {
    $this->actingAs(schoolAdmin());

    saveSmsSettings(['sparrow_token' => 'sparrow-secret-123']);
    saveSmsSettings(['sparrow_token' => 'sparrow-secret-789']);

    $logs = AuditLog::where('action', 'sms.settings_updated')->orderBy('id')->get();
    expect($logs->pluck('changes')->all())->toBe([
        ['changed' => ['sms_gateway', 'sparrow_token', 'sparrow_identity', 'sms_absence_enabled', 'sms_fee_due_enabled']],
        ['changed' => ['sparrow_token']],
    ])->and(json_encode($logs->pluck('changes')))->not->toContain('sparrow-secret');
});

it('sends the decrypted token over HTTPS to the chosen gateway', function (string $gateway, string $key, string $url, array $reply, string $field) {
    app(SmsSettings::class)->save(['sms_gateway' => $gateway, $key => 'gateway-secret']);
    Http::preventStrayRequests();
    Http::fake([$url => Http::response($reply)]);

    $result = app(SmsService::class)->send('9841234567', 'Test message', 'custom');

    expect($result['success'])->toBeTrue();
    Http::assertSent(fn (Request $request) => $request->url() === $url && $request[$field] === 'gateway-secret');
})->with([
    'sparrow' => ['sparrow', 'sparrow_token', 'https://api.sparrowsms.com/v2/sms/', ['response_code' => 200, 'response' => 'Queued'], 'token'],
    'aakash' => ['aakash', 'aakash_auth_token', 'https://aakashsms.com/admin/public/sms/v3/send', ['error' => false, 'data' => ['message_id' => 'm-1']], 'auth_token'],
]);

it('encrypts tokens that were saved in plain text before', function () {
    $other = $this->makeSchool('other');
    app(SettingsService::class)->set(['sparrow_token' => 'plain-sparrow', 'aakash_auth_token' => 'plain-aakash']);
    $this->actAsSchool($other);
    app(SettingsService::class)->set(['sparrow_token' => 'other-plain']);
    $this->actAsSchool($this->school);
    $migration = require database_path('migrations/2026_11_27_125122_encrypt_sms_gateway_tokens_in_settings.php');

    $migration->up();
    $migration->up(); // already encrypted rows are left alone

    app()->forgetInstance(SettingsService::class);
    expect(Setting::withoutGlobalScope(SchoolScope::class)->whereIn('key', SmsSettings::SECRET_KEYS)->pluck('value')->all())
        ->toHaveCount(3)
        ->each->not->toStartWith('plain');
    expect(app(SmsSettings::class)->secret('sparrow_token'))->toBe('plain-sparrow')
        ->and(app(SmsSettings::class)->secret('aakash_auth_token'))->toBe('plain-aakash');
    $this->actAsSchool($other);
    expect(app(SmsSettings::class)->secret('sparrow_token'))->toBe('other-plain');
});
