<?php

use App\Http\Controllers\Admin\Transport\TransportController;
use Illuminate\Support\Facades\Route;

/*
| Transport Management Routes (Tier 3).
| Guarded by module:transport and can:manage-transport.
*/

Route::middleware('module:transport')->prefix('transport')->name('transport.')->group(function () {
    Route::middleware('can:manage-transport')->group(function () {
        Route::get('/', [TransportController::class, 'index'])->name('index');
        Route::get('vehicles/create', [TransportController::class, 'createVehicle'])->name('vehicles.create');
        Route::post('vehicles', [TransportController::class, 'storeVehicle'])->name('vehicles.store');

        Route::get('routes', [TransportController::class, 'routes'])->name('routes');
        Route::get('routes/create', [TransportController::class, 'createRoute'])->name('routes.create');
        Route::post('routes', [TransportController::class, 'storeRoute'])->name('routes.store');
        Route::post('routes/{route}/stops', [TransportController::class, 'storePickupPoint'])->name('routes.stops.store');

        Route::get('assign', [TransportController::class, 'assign'])->name('assign');
        Route::post('assign', [TransportController::class, 'storeAssign'])->name('assign.store');
    });
});
