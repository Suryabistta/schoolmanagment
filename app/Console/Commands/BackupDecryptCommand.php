<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupEncryptor;
use App\Services\Backup\BackupStore;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Turns an encrypted backup (*.enc, from backup:database or backup:files) back into the plain
 * .sql.gz / .sqlite.gz / .tar.gz file, using BACKUP_ENCRYPTION_KEY from .env.
 */
class BackupDecryptCommand extends Command
{
    protected $signature = 'backup:decrypt
        {file : An encrypted backup: a path, or a file name in storage/app/backups}
        {--output= : Where to write the decrypted file (default: the same path without .enc)}';

    protected $description = 'Decrypt an encrypted backup so it can be restored';

    public function handle(BackupEncryptor $encryptor, BackupStore $store): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file) && is_file($store->localDir().'/'.$file)) {
            $file = $store->localDir().'/'.$file;
        }
        if (! is_file($file)) {
            $this->error("Backup not found: {$file}");

            return self::FAILURE;
        }
        if (! $encryptor->hasKey()) {
            $this->error('Set BACKUP_ENCRYPTION_KEY in .env to the key the backup was made with.');

            return self::FAILURE;
        }

        $output = $this->option('output') ?: (str_ends_with($file, BackupEncryptor::EXTENSION) ? substr($file, 0, -strlen(BackupEncryptor::EXTENSION)) : $file.'.decrypted');
        if (file_exists($output)) {
            $this->error("{$output} already exists. Move it away or pass --output.");

            return self::FAILURE;
        }

        try {
            $encryptor->decrypt($file, $output);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Decrypted to {$output}");

        return self::SUCCESS;
    }
}
