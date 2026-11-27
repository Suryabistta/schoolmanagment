<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * SMS gateway tokens used to be saved as plain text in each school's settings. Encrypt the ones
 * already saved (App\Services\Sms\SmsSettings now reads them encrypted). Rows that are already
 * encrypted are left alone, so running this twice is harmless.
 */
return new class extends Migration
{
    private const KEYS = ['sparrow_token', 'aakash_auth_token'];

    public function up(): void
    {
        $this->rewrite(fn (string $value) => $this->isEncrypted($value) ? null : Crypt::encryptString($value));
    }

    /** Puts the tokens back as plain text, for the code before this change. */
    public function down(): void
    {
        $this->rewrite(fn (string $value) => $this->isEncrypted($value) ? Crypt::decryptString($value) : null);
    }

    /** @param  callable(string): ?string  $transform  the new value, or null to leave the row as it is */
    private function rewrite(callable $transform): void
    {
        DB::table('settings')
            ->whereIn('key', self::KEYS)
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->orderBy('id')
            ->each(function (object $row) use ($transform) {
                $value = $transform($row->value);
                if ($value === null) {
                    return;
                }

                DB::table('settings')->where('id', $row->id)->update(['value' => $value, 'updated_at' => now()]);
                Cache::forget("school:{$row->school_id}:settings"); // SettingsService's cache key
            });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
