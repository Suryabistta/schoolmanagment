<?php

use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\FacilityImageController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:facilities')->group(function () {
    Route::patch('facilities/{facility}/status', [FacilityController::class, 'status'])->name('facilities.status');
    Route::patch('facilities/{facility}/move', [FacilityController::class, 'move'])->name('facilities.move');
    Route::resource('facilities', FacilityController::class)->except('show');

    Route::scopeBindings()->group(function () {
        Route::post('facilities/{facility}/images', [FacilityImageController::class, 'store'])->name('facilities.images.store');
        Route::put('facilities/{facility}/images/{image}', [FacilityImageController::class, 'update'])->name('facilities.images.update');
        Route::patch('facilities/{facility}/images/{image}/move', [FacilityImageController::class, 'move'])->name('facilities.images.move');
        Route::delete('facilities/{facility}/images/{image}', [FacilityImageController::class, 'destroy'])->name('facilities.images.destroy');
    });
});
