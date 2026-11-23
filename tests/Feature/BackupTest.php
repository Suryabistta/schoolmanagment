<?php

use App\Services\Backup\BackupStore;
use Illuminate\Support\Facades\Storage;

it('copies backups offsite and keeps only the newest copies there', function () {
    Storage::fake('offsite');
    config(['backup.disk' => 'offsite', 'backup.keep' => 2]);
    $store = app(BackupStore::class);
    $dir = sys_get_temp_dir().'/backup-test-'.uniqid();
    mkdir($dir);

    foreach (['files-20260101-000000.tar.gz', 'files-20260102-000000.tar.gz', 'files-20260103-000000.tar.gz'] as $name) {
        file_put_contents("{$dir}/{$name}", 'x');
        expect($store->offsite("{$dir}/{$name}"))->toBe('offsite:backups/'.$name);
    }
    $store->prune('files');

    expect(Storage::disk('offsite')->files('backups'))->toBe(['backups/files-20260102-000000.tar.gz', 'backups/files-20260103-000000.tar.gz']);
    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);
});
