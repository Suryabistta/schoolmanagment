<?php

use App\Services\Backup\BackupEncryptor;
use App\Services\Backup\BackupStore;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Never touch this machine's real storage/app/backups.
    $this->storageRoot = sys_get_temp_dir().'/backup-test-'.uniqid();
    mkdir($this->storageRoot.'/app', 0777, true);
    $this->app->useStoragePath($this->storageRoot);
    config(['backup.encryption_key' => null, 'backup.disk' => null]);
});

afterEach(function () {
    Process::run(['rm', '-rf', $this->storageRoot]);
});

function backupKey(): string
{
    return base64_encode(random_bytes(32));
}

/** A SQLite file standing in for the database (the test database itself is in memory). */
function fakeSqliteDatabase(string $contents): void
{
    $path = storage_path('app/school.sqlite');
    file_put_contents($path, $contents);
    config(['database.connections.sqlite.database' => $path]);
}

it('copies backups offsite and keeps only the newest copies there', function () {
    Storage::fake('offsite');
    config(['backup.disk' => 'offsite', 'backup.keep' => 2]);
    $store = app(BackupStore::class);
    $dir = $store->localDir();

    foreach (['files-20260101-000000.tar.gz', 'files-20260102-000000.tar.gz', 'files-20260103-000000.tar.gz'] as $name) {
        file_put_contents("{$dir}/{$name}", 'x');
        expect($store->offsite("{$dir}/{$name}"))->toBe('offsite:backups/'.$name);
    }
    $store->prune('files');

    expect(Storage::disk('offsite')->files('backups'))->toBe(['backups/files-20260102-000000.tar.gz', 'backups/files-20260103-000000.tar.gz']);
});

it('prunes old unencrypted and new encrypted backups together, oldest first', function () {
    $store = app(BackupStore::class);
    $dir = $store->localDir();
    foreach (['db-20261101-000000.sqlite.gz', 'db-20261102-000000.sqlite.gz.enc', 'db-20261103-000000.sqlite.gz.enc'] as $name) {
        file_put_contents("{$dir}/{$name}", 'x');
    }

    expect($store->prune('db', 2))->toBe(1)
        ->and(array_map('basename', glob("{$dir}/db-*")))->toBe(['db-20261102-000000.sqlite.gz.enc', 'db-20261103-000000.sqlite.gz.enc']);
});

it('encrypts the database backup, copies only the encrypted file offsite, and backup:decrypt restores it', function () {
    Storage::fake('offsite');
    config(['backup.encryption_key' => backupKey(), 'backup.disk' => 'offsite']);
    fakeSqliteDatabase('SQLite format 3 – Asha Testkumar, Grade 5');

    $this->artisan('backup:database')->assertSuccessful();

    $files = glob(app(BackupStore::class)->localDir().'/db-*');
    expect($files)->toHaveCount(1)
        ->and($files[0])->toEndWith('.sqlite.gz.enc')
        ->and(app(BackupEncryptor::class)->isEncrypted($files[0]))->toBeTrue()
        ->and(file_get_contents($files[0]))->not->toContain('Asha');
    expect(Storage::disk('offsite')->files('backups'))->toBe(['backups/'.basename($files[0])]);

    $this->artisan('backup:decrypt', ['file' => basename($files[0])])->assertSuccessful();

    expect(gzdecode(file_get_contents(substr($files[0], 0, -4))))->toBe('SQLite format 3 – Asha Testkumar, Grade 5');
});

it('encrypts the files backup and leaves no plain archive behind', function () {
    config(['backup.encryption_key' => backupKey()]);
    mkdir(storage_path('app/private/students'), 0777, true);
    file_put_contents(storage_path('app/private/students/asha.jpg'), 'photo-bytes');

    $this->artisan('backup:files')->assertSuccessful();

    $files = glob(app(BackupStore::class)->localDir().'/files-*');
    expect(array_map('basename', $files))->toHaveCount(1)
        ->and($files[0])->toEndWith('.tar.gz.enc');

    $this->artisan('backup:decrypt', ['file' => $files[0]])->assertSuccessful();
    $listing = Process::run(['tar', '-tzf', substr($files[0], 0, -4)])->output();
    expect($listing)->toContain('private/students/asha.jpg');
});

it('fails loudly in production without a key and keeps the backup off the offsite disk', function () {
    Storage::fake('offsite');
    config(['backup.disk' => 'offsite']);
    app()->detectEnvironment(fn () => 'production');
    fakeSqliteDatabase('SQLite format 3');

    $this->artisan('backup:database')
        ->expectsOutputToContain('BACKUP_ENCRYPTION_KEY is not set')
        ->assertFailed();

    expect(glob(app(BackupStore::class)->localDir().'/db-*.sqlite.gz'))->toHaveCount(1)
        ->and(Storage::disk('offsite')->files('backups'))->toBe([]);
});

it('refuses to copy an unencrypted backup offsite in production', function () {
    Storage::fake('offsite');
    config(['backup.disk' => 'offsite']);
    app()->detectEnvironment(fn () => 'production');
    $file = app(BackupStore::class)->localDir().'/db-20261101-000000.sql.gz';
    file_put_contents($file, gzencode('dump'));

    expect(fn () => app(BackupStore::class)->offsite($file))->toThrow(RuntimeException::class, 'Refusing to copy an unencrypted backup offsite');
    expect(Storage::disk('offsite')->files('backups'))->toBe([]);
});

it('keeps plain backups working outside production, with a warning', function () {
    Storage::fake('offsite');
    config(['backup.disk' => 'offsite']);
    fakeSqliteDatabase('SQLite format 3');

    $this->artisan('backup:database')
        ->expectsOutputToContain('This backup is not encrypted')
        ->assertSuccessful();

    expect(Storage::disk('offsite')->files('backups'))->toHaveCount(1);
});

it('round-trips files of any size through the encryptor', function (int $bytes) {
    config(['backup.encryption_key' => backupKey()]);
    $dir = app(BackupStore::class)->localDir();
    $plain = $bytes > 0 ? random_bytes($bytes) : '';
    file_put_contents("{$dir}/plain", $plain);
    $encryptor = app(BackupEncryptor::class);

    $encryptor->encrypt("{$dir}/plain", "{$dir}/sealed");
    $encryptor->decrypt("{$dir}/sealed", "{$dir}/restored");

    expect(file_get_contents("{$dir}/restored") === $plain)->toBeTrue();
})->with([
    'empty' => 0,
    'exactly two chunks' => 131072,
    'several chunks and a partial one' => 200001,
]);

it('refuses to decrypt with the wrong key or a truncated file, writing nothing', function (Closure $tamper) {
    config(['backup.encryption_key' => backupKey()]);
    $dir = app(BackupStore::class)->localDir();
    file_put_contents("{$dir}/plain", random_bytes(100000));
    app(BackupEncryptor::class)->encrypt("{$dir}/plain", "{$dir}/db-1.sql.gz.enc");
    $tamper("{$dir}/db-1.sql.gz.enc");

    $this->artisan('backup:decrypt', ['file' => "{$dir}/db-1.sql.gz.enc"])->assertFailed();

    expect(file_exists("{$dir}/db-1.sql.gz"))->toBeFalse();
})->with([
    'wrong key' => fn () => config(['backup.encryption_key' => backupKey()]),
    'truncated' => fn (string $file) => file_put_contents($file, substr(file_get_contents($file), 0, -100)),
    'last chunk dropped' => fn (string $file) => file_put_contents($file, substr(file_get_contents($file), 0, 8 + 24 + 65536 + 17)),
]);

it('fails with a clear message on an invalid key and keeps tonight\'s plain backup on this server', function () {
    config(['backup.encryption_key' => 'CHANGE_ME']);
    fakeSqliteDatabase('SQLite format 3');

    expect(fn () => $this->artisan('backup:database')->run())
        ->toThrow(RuntimeException::class, 'BACKUP_ENCRYPTION_KEY must be 32 random bytes');

    expect(array_map('basename', glob(app(BackupStore::class)->localDir().'/db-*')))
        ->toHaveCount(1)
        ->each->toEndWith('.sqlite.gz');
});
