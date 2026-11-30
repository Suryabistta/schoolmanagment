<?php

namespace App\Services\Sms;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Per-school SMS gateway settings, kept in the school's settings table. Gateway tokens are stored
 * encrypted (APP_KEY) and are never shown back in the admin form or written to the audit log,
 * the same way as the fee gateway secrets (App\Services\Fees\FeeSettings).
 */
class SmsSettings
{
    public const SECRET_KEYS = ['sparrow_token', 'aakash_auth_token'];

    public const KEYS = [
        'sms_gateway', 'sparrow_token', 'sparrow_identity', 'aakash_auth_token',
        'sms_absence_enabled', 'sms_fee_due_enabled',
    ];

    public function __construct(private SettingsService $settings) {}

    /** sparrow | aakash | mock (nothing chosen yet). */
    public function gateway(): string
    {
        return (string) ($this->settings->get('sms_gateway') ?: 'mock');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->settings->get($key, $default);
    }

    public function secret(string $key): ?string
    {
        $stored = $this->settings->get($key);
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
        return (bool) $this->settings->get($key);
    }

    /**
     * Saves the given settings. Secrets are encrypted here; a blank secret keeps the saved one.
     *
     * @param  array<string, ?string>  $values  plain values
     * @return list<string> names of the settings that changed (never their values)
     */
    public function save(array $values): array
    {
        $store = [];
        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $values)) {
                continue;
            }
            $value = $values[$key];

            if (in_array($key, self::SECRET_KEYS, true)) {
                if ($value === null || $value === '' || $value === $this->secret($key)) {
                    continue;
                }
                $store[$key] = Crypt::encryptString($value);

                continue;
            }

            $value = $value === null ? null : (string) $value;
            if ($value !== $this->settings->get($key)) {
                $store[$key] = $value;
            }
        }

        if ($store !== []) {
            $this->settings->set($store);
        }

        return array_keys($store);
    }
}
