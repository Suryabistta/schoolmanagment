<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Nightly backup of uploaded files (photos, PDFs, logos: storage/app/public and storage/app/private)
 * to storage/app/backups/files-*.tar.gz.enc (encrypted with BACKUP_ENCRYPTION_KEY; restore with
 * backup:decrypt), plus an offsite copy when BACKUP_DISK is set.
 */
class BackupFilesCommand extends Command
{
    protected $signature = 'backup:files {--keep= : How many backups to keep}';

    protected $description = 'Back up uploaded files to storage/app/backups';

    public function handle(BackupStore $store): int
    {
        $folders = array_values(array_filter(['public', 'private'], fn ($f) => is_dir(storage_path('app/'.$f))));
        if ($folders === []) {
            $this->warn('Nothing to back up.');

            return self::SUCCESS;
        }
        $file = $store->newFile('files-'.now()->format('Ymd-His').'.tar.gz');
        $result = Process::timeout(3600)->run(['tar', '-czf', $file, '--exclude=.gitignore', '-C', storage_path('app'), ...$folders]);
        if ($result->failed() || ! is_file($file)) {
            @unlink($file);
            throw new RuntimeException('Could not write the files backup: '.$result->errorOutput());
        }

        ['file' => $file, 'remote' => $remote, 'removed' => $removed] = $store->store($file, 'files', $this->option('keep') !== null ? (int) $this->option('keep') : null);
        $this->info('Files backup written: '.basename($file).' ('.round(filesize($file) / 1024).' KB)'.($remote ? ", copied to {$remote}" : '').". Removed {$removed} old backup(s).");

        if ($store->missingRequiredKey()) {
            Log::error('Files backup is not encrypted and was not copied offsite: BACKUP_ENCRYPTION_KEY is not set.', ['file' => basename($file)]);
            $this->error(BackupStore::MISSING_KEY);

            return self::FAILURE;
        }
        if (! $store->encrypts()) {
            $this->warn('This backup is not encrypted. Set BACKUP_ENCRYPTION_KEY to encrypt backups.');
        }

        return self::SUCCESS;
    }
}
