<?php

/*
| Data lifecycle: whole-school exports, closing (offboarding) a school, and per-student export and
| erasure under the Individual Privacy Act 2075. See docs/03-SAAS-ARCHITECTURE.md §11 and
| docs/05-SCHOOL-MANAGEMENT.md (Privacy requests).
*/

return [
    // Whole-school export archives are deleted this many days after they are ready (data:prune-exports, daily).
    'export_keep_days' => (int) env('DATA_EXPORT_KEEP_DAYS', 7),

    // Minutes a download link stays valid. The page makes a fresh one each time it is shown.
    'export_link_minutes' => 15,

    // Queue connection and queue for the export job (it can run for many minutes on a big school). Empty = the
    // default ones. In production use the "exports" connection (config/queue.php) with its own worker; see docs/02-SETUP.md.
    'export_queue_connection' => env('DATA_EXPORT_QUEUE_CONNECTION'),
    'export_queue' => env('DATA_EXPORT_QUEUE'),

    // Most seconds the export job may run.
    'export_timeout' => (int) env('DATA_EXPORT_TIMEOUT', 3600),

    // Written into the export's manifest.json as the app version (e.g. the release tag or commit). Optional.
    'app_version' => env('APP_VERSION'),

    // Days between "Close school" and the permanent purge, unless the console sets another number when closing.
    'close_grace_days' => (int) env('SCHOOL_CLOSE_GRACE_DAYS', 30),

    // Soft-deleted ("removed") students have their personal data erased this many days after deletion by
    // students:purge-deleted (daily). Null = never: the command does nothing until a period is chosen.
    'deleted_student_retention_days' => env('DELETED_STUDENT_RETENTION_DAYS') === null || env('DELETED_STUDENT_RETENTION_DAYS') === ''
        ? null
        : (int) env('DELETED_STUDENT_RETENTION_DAYS'),
];
