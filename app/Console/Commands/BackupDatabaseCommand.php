<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Nightly database backup to storage/app/backups (gzip, then encrypted with BACKUP_ENCRYPTION_KEY:
 * db-*.sql.gz.enc), keeping the newest BACKUP_KEEP (default 14). Restore with backup:decrypt.
 * SQLite: file copy. MySQL/MariaDB: mysqldump. PostgreSQL: pg_dump. Copy the folder off the server
 * automatically by setting BACKUP_DISK to a filesystem disk such as s3 (see BackupStore).
 */
class BackupDatabaseCommand extends Command
{
    protected $signature = 'backup:database {--keep= : How many backups to keep}';

    protected $description = 'Back up the database to storage/app/backups';

    public function handle(BackupStore $store): int
    {
        $name = config('database.default');
        $db = config("database.connections.{$name}");

        $raw = match ($db['driver']) {
            'sqlite' => file_get_contents($db['database']),
            'mysql', 'mariadb' => $this->dump(['mysqldump', '--single-transaction', '--quick', '--routines', '-h', $db['host'], '-P', (string) $db['port'], '-u', $db['username'], $db['database']], ['MYSQL_PWD' => (string) $db['password']]),
            'pgsql' => $this->dump(['pg_dump', '-h', $db['host'], '-p', (string) $db['port'], '-U', $db['username'], $db['database']], ['PGPASSWORD' => (string) $db['password']]),
            default => throw new RuntimeException("Unsupported database driver {$db['driver']}"),
        };
        $file = $store->newFile('db-'.now()->format('Ymd-His').'.'.($db['driver'] === 'sqlite' ? 'sqlite' : 'sql').'.gz');
        file_put_contents($file, gzencode($raw, 6));
        unset($raw);

        ['file' => $file, 'remote' => $remote, 'removed' => $removed] = $store->store($file, 'db', $this->option('keep') !== null ? (int) $this->option('keep') : null);

        $this->info('Backup written: '.basename($file).' ('.round(filesize($file) / 1024).' KB)'.($remote ? ", copied to {$remote}" : ', no offsite copy (set BACKUP_DISK)').". Removed {$removed} old backup(s).");

        if ($store->missingRequiredKey()) {
            Log::error('Database backup is not encrypted and was not copied offsite: BACKUP_ENCRYPTION_KEY is not set.', ['file' => basename($file)]);
            $this->error(BackupStore::MISSING_KEY);

            return self::FAILURE;
        }
        if (! $store->encrypts()) {
            $this->warn('This backup is not encrypted. Set BACKUP_ENCRYPTION_KEY to encrypt backups.');
        }

        return self::SUCCESS;
    }

    private function dump(array $command, array $env): string
    {
        $result = Process::env($env)->timeout(1800)->run($command);
        if ($result->failed()) {
            throw new RuntimeException('Backup failed: '.$result->errorOutput());
        }

        return $result->output();
    }
}
