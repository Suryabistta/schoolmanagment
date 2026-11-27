<?php

namespace App\Services\Fees;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Per-school fee settings, kept in the school's settings table. Gateway secrets are stored
 * encrypted (APP_KEY) and are never shown back in the admin form or written to the audit log.
 */
class FeeSettings
{
    public const SECRET_KEYS = ['fees_esewa_secret_key', 'fees_khalti_secret_key'];

    public const KEYS = [
        'fees_due_day', 'fees_late_fine', 'fees_fine_grace_days', 'fees_bank_requires_approval',
        'fees_esewa_enabled', 'fees_esewa_mode', 'fees_esewa_merchant_code', 'fees_esewa_secret_key',
        'fees_khalti_enabled', 'fees_khalti_mode', 'fees_khalti_secret_key',
    ];

    public function __construct(private SettingsService $settings) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->settings->get($key, $default);
    }

    /** BS day of month invoices fall due (default 15). */
    public function dueDay(): int
    {
        return max(1, min(28, (int) $this->get('fees_due_day', 15)));
    }

    /** Flat late fine in paisa, charged once per invoice after the due date plus grace days. */
    public function lateFine(): int
    {
        return max(0, (int) $this->get('fees_late_fine', 0));
    }

    public function graceDays(): int
    {
        return max(0, (int) $this->get('fees_fine_grace_days', 0));
    }

    /** Bank deposits recorded by an accountant wait for an admin's approval before they count. */
    public function bankRequiresApproval(): bool
    {
        return $this->get('fees_bank_requires_approval') === '1';
    }

    /** Online gateways are off by default; the school switches each one on in fee settings. */
    public function enabled(string $gateway): bool
    {
        return $this->get("fees_{$gateway}_enabled") === '1';
    }

    public function mode(string $gateway): string
    {
        return $this->get("fees_{$gateway}_mode") === 'production' ? 'production' : 'sandbox';
    }

    /** Sandbox: the gateway's test system, where no real money moves. */
    public function isTestMode(string $gateway): bool
    {
        return $this->mode($gateway) === 'sandbox';
    }

    /** Sandbox payments may run on staging/local (receipts marked TEST) but are never started or settled in production. */
    public static function allowsTestPayments(): bool
    {
        return ! app()->isProduction();
    }

    /** The gateway's mode may take payments here: live mode anywhere, sandbox only outside production. */
    public function modeAllowed(string $gateway): bool
    {
        return ! $this->isTestMode($gateway) || self::allowsTestPayments();
    }

    /** @return list<string> keys of switched-on gateways currently in sandbox (test) mode */
    public function testModeGateways(): array
    {
        return array_values(array_filter(['esewa', 'khalti'], fn (string $gateway) => $this->enabled($gateway) && $this->isTestMode($gateway)));
    }

    public function secret(string $key): ?string
    {
        $stored = $this->get($key);
        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return null;
        }
    }

    public function hasSecret(string $key): bool
    {
        return (bool) $this->get($key);
    }

    /** @param  array<string, ?string>  $values  plain values; secrets are encrypted here, blank secrets keep the old one */
    public function save(array $values): void
    {
        $store = [];
        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $values)) {
                continue;
            }
            $value = $values[$key];
            if (in_array($key, self::SECRET_KEYS, true)) {
                if ($value === null || $value === '') {
                    continue;
                }
                $value = Crypt::encryptString($value);
            }
            $store[$key] = $value === null ? null : (string) $value;
        }
        $this->settings->set($store);
    }
}
