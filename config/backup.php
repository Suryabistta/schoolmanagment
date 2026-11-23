<?php

return [
    // A filesystem disk (config/filesystems.php) that receives a copy of every backup, e.g. "s3". Empty = local only.
    'disk' => env('BACKUP_DISK'),

    // How many backups of each kind (database, files) to keep, locally and offsite.
    'keep' => (int) env('BACKUP_KEEP', 14),
];
