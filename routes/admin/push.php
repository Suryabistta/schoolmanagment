<?php

use App\Http\Controllers\Admin\PushController;
use Illuminate\Support\Facades\Route;

Route::middleware(['module:push', 'can:manage-settings'])->prefix('app-notifications')->name('push.')->group(function () {
    Route::get('/', [PushController::class, 'index'])->name('index');
    Route::put('settings', [PushController::class, 'updateSettings'])->name('settings');
    Route::post('/', [PushController::class, 'store'])->middleware('throttle:10,1')->name('store');
});
