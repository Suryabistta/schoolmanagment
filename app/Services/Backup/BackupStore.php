<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Where backups live: storage/app/backups on this server, plus (when BACKUP_DISK names a configured
 * filesystem disk, e.g. "s3") an offsite copy under backups/ on that disk. Keeps the newest N of each kind.
 */
class BackupStore
{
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

    /** Copies a finished local backup offsite (if configured). Returns the remote path, or null when not configured. */
    public function offsite(string $file): ?string
    {
        $disk = config('backup.disk');
        if (! $disk) {
            return null;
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
