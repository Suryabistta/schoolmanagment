<?php

return [
    // A filesystem disk (config/filesystems.php) that receives a copy of every backup, e.g. "s3". Empty = local only.
    'disk' => env('BACKUP_DISK'),

    // How many backups of each kind (database, files) to keep, locally and offsite.
    'keep' => (int) env('BACKUP_KEEP', 14),

    // 32 random bytes, base64 ("openssl rand -base64 32"). Backups are encrypted with it (backup:decrypt to restore).
    // Required in production: without it backups stay unencrypted on this server and are never copied offsite.
    // Keep a copy outside this server: a lost key means the backups cannot be restored.
    'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
];
