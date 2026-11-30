<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Where backups live: storage/app/backups on this server, plus (when BACKUP_DISK names a configured
 * filesystem disk, e.g. "s3") an offsite copy under backups/ on that disk. Keeps the newest N of each kind.
 * Backups hold children's personal data, so with BACKUP_ENCRYPTION_KEY set they are encrypted
 * (BackupEncryptor, *.enc) before they are kept or copied; production never copies an unencrypted one offsite.
 */
class BackupStore
{
    public const MISSING_KEY = 'BACKUP_ENCRYPTION_KEY is not set: this backup is NOT encrypted, is kept on this server only and was NOT copied offsite. Generate a key with "openssl rand -base64 32", set it in .env and keep a copy somewhere safe (without it backups cannot be restored).';

    public function __construct(private BackupEncryptor $encryptor) {}

    /**
     * Creates an empty file only this user can read, for a backup to be written into before it is sealed.
     */
    public function newFile(string $name): string
    {
        $file = $this->localDir().'/'.$name;
        if (! touch($file) || ! chmod($file, 0600)) {
            throw new RuntimeException("Cannot create {$file}");
        }

        return $file;
    }

    /**
     * Seals a finished backup, copies it offsite (never unencrypted in production) and prunes old ones.
     *
     * @return array{file: string, remote: ?string, removed: int}
     */
    public function store(string $file, string $prefix, ?int $keep = null): array
    {
        $file = $this->seal($file);
        $remote = $this->missingRequiredKey() ? null : $this->offsite($file);

        return ['file' => $file, 'remote' => $remote, 'removed' => $this->prune($prefix, $keep)];
    }

    public function localDir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            throw new RuntimeException("Cannot create {$dir}");
        }

        return $dir;
    }

    public function keep(): int
    {
        return max(1, (int) config('backup.keep', 14));
    }

    /** True when backups will be encrypted (BACKUP_ENCRYPTION_KEY is set). */
    public function encrypts(): bool
    {
        return $this->encryptor->hasKey();
    }

    /** Production must not keep making backups it cannot encrypt: the commands fail loudly when this is true. */
    public function missingRequiredKey(): bool
    {
        return app()->isProduction() && ! $this->encrypts();
    }

    /**
     * Encrypts a finished backup (when a key is set) and removes the plain copy.
     * Returns the file to keep: "{file}.enc", or the plain file when there is no key.
     */
    public function seal(string $file): string
    {
        if (! $this->encrypts()) {
            chmod($file, 0640);

            return $file;
        }

        // If encryption fails (bad key, full disk) the error surfaces and tonight's plain copy stays here, owner-only.
        $encrypted = $file.BackupEncryptor::EXTENSION;
        $this->encryptor->encrypt($file, $encrypted);
        unlink($file);

        return $encrypted;
    }

    /** Copies a finished local backup offsite (if configured). Returns the remote path, or null when not configured. */
    public function offsite(string $file): ?string
    {
        $disk = config('backup.disk');
        if (! $disk) {
            return null;
        }
        if (app()->isProduction() && ! $this->encryptor->isEncrypted($file)) {
            throw new RuntimeException('Refusing to copy an unencrypted backup offsite in production. Set BACKUP_ENCRYPTION_KEY.');
        }
        $path = 'backups/'.basename($file);
        $stream = fopen($file, 'rb');
        try {
            Storage::disk($disk)->writeStream($path, $stream);
        } finally {
            is_resource($stream) && fclose($stream);
        }

        return $disk.':'.$path;
    }

    /** Deletes all but the newest $keep files matching "{prefix}-*" locally and offsite. Returns how many were removed. */
    public function prune(string $prefix, ?int $keep = null): int
    {
        $keep ??= $this->keep();
        $local = collect(glob($this->localDir()."/{$prefix}-*"))->sort()->reverse()->slice($keep);
        $local->each(fn ($f) => @unlink($f));
        $removed = $local->count();

        if ($disk = config('backup.disk')) {
            try {
                $remote = collect(Storage::disk($disk)->files('backups'))->filter(fn ($f) => str_starts_with(basename($f), $prefix.'-'))->sort()->reverse()->slice($keep);
                Storage::disk($disk)->delete($remote->all());
                $removed += $remote->count();
            } catch (Throwable) {
                // Offsite pruning failing must not fail the backup itself.
            }
        }

        return $removed;
    }
}
