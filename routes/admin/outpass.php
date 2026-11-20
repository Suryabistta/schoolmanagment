<?php

use App\Http\Controllers\Admin\Outpass\OutpassController;
use Illuminate\Support\Facades\Route;

/*
| Gate Pass & Student Outpass Routes (Tier 4).
| Guarded by module:outpass and can:manage-outpass.
*/

Route::middleware('module:outpass')->prefix('outpass')->name('outpass.')->group(function () {
    Route::middleware('can:manage-outpass')->group(function () {
        Route::get('/', [OutpassController::class, 'index'])->name('index');
        Route::get('create', [OutpassController::class, 'create'])->name('create');
        Route::post('/', [OutpassController::class, 'store'])->name('store');

        Route::post('{outpass}/depart', [OutpassController::class, 'markDeparted'])->name('depart');
        Route::post('{outpass}/return', [OutpassController::class, 'markReturned'])->name('return');
        Route::get('{outpass}/slip', [OutpassController::class, 'slip'])->name('slip');
    });
});
