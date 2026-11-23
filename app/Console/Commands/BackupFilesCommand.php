<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Nightly backup of uploaded files (photos, PDFs, logos: storage/app/public and storage/app/private)
 * to storage/app/backups/files-*.tar.gz, plus an offsite copy when BACKUP_DISK is set.
 */
class BackupFilesCommand extends Command
{
    protected $signature = 'backup:files {--keep= : How many backups to keep}';

    protected $description = 'Back up uploaded files to storage/app/backups';

    public function handle(BackupStore $store): int
    {
        $file = $store->localDir().'/files-'.now()->format('Ymd-His').'.tar.gz';
        $folders = array_values(array_filter(['public', 'private'], fn ($f) => is_dir(storage_path('app/'.$f))));
        if ($folders === []) {
            $this->warn('Nothing to back up.');

            return self::SUCCESS;
        }
        $result = Process::timeout(3600)->run(['tar', '-czf', $file, '--exclude=.gitignore', '-C', storage_path('app'), ...$folders]);
        if ($result->failed() || ! is_file($file)) {
            @unlink($file);
            throw new RuntimeException('Could not write the files backup: '.$result->errorOutput());
        }
        chmod($file, 0640);

        $remote = $store->offsite($file);
        $removed = $store->prune('files', $this->option('keep') !== null ? (int) $this->option('keep') : null);
        $this->info('Files backup written: '.basename($file).' ('.round(filesize($file) / 1024).' KB)'.($remote ? ", copied to {$remote}" : '').". Removed {$removed} old backup(s).");

        return self::SUCCESS;
    }
}
