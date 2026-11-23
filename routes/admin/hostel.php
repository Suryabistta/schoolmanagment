<?php

use App\Http\Controllers\Admin\Hostel\HostelController;
use Illuminate\Support\Facades\Route;

/*
| Hostel & Boarding Routes (Tier 4).
| Guarded by module:hostel and can:manage-hostel.
*/

Route::middleware('module:hostel')->prefix('hostel')->name('hostel.')->group(function () {
    Route::middleware('can:manage-hostel')->group(function () {
        Route::get('/', [HostelController::class, 'index'])->name('index');
        Route::get('buildings/create', [HostelController::class, 'createBuilding'])->name('buildings.create');
        Route::post('buildings', [HostelController::class, 'storeBuilding'])->name('buildings.store');
        Route::get('buildings/{building}/edit', [HostelController::class, 'editBuilding'])->name('buildings.edit');
        Route::put('buildings/{building}', [HostelController::class, 'updateBuilding'])->name('buildings.update');
        Route::delete('buildings/{building}', [HostelController::class, 'destroyBuilding'])->name('buildings.destroy');

        Route::get('buildings/{building}/rooms', [HostelController::class, 'rooms'])->name('rooms');
        Route::post('buildings/{building}/rooms', [HostelController::class, 'storeRoom'])->name('rooms.store');
        Route::delete('buildings/{building}/rooms/{room}', [HostelController::class, 'destroyRoom'])->name('rooms.destroy');

        Route::get('allocations', [HostelController::class, 'allocations'])->name('allocations');
        Route::get('allocations/create', [HostelController::class, 'createAllocation'])->name('allocations.create');
        Route::post('allocations', [HostelController::class, 'storeAllocation'])->name('allocations.store');
        Route::post('allocations/{allocation}/vacate', [HostelController::class, 'vacate'])->name('allocations.vacate');
    });
});
