<?php

use App\Http\Controllers\Admin\DataExportController;
use Illuminate\Support\Facades\Route;

/*
| Settings → Your school's data (docs/03-SAAS-ARCHITECTURE.md §11): export everything the platform holds for
| the school. School admins only, like the rest of Settings. Per-student export and erasure live with the
| students (routes/admin/school.php).
*/

Route::middleware('can:manage-settings')->group(function () {
    Route::get('settings/data-export', [DataExportController::class, 'index'])->name('data-export.index');
    Route::post('settings/data-export', [DataExportController::class, 'store'])->middleware('throttle:5,1')->name('data-export.store');
    // Short-lived signed link from the page (relative, so it works on every host of the school).
    Route::get('settings/data-export/{export}/download', [DataExportController::class, 'download'])
        ->middleware(['signed:relative', 'throttle:20,1'])->name('data-export.download');
});
