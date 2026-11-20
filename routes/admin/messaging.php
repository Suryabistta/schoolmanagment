<?php

use App\Http\Controllers\Admin\Messaging\MessagingController;
use Illuminate\Support\Facades\Route;

/*
| Nepal SMS & Messaging Gateway (Tier 2).
| Guarded by module:messaging and can:manage-settings.
*/

Route::middleware('module:messaging')->prefix('messaging')->name('messaging.')->group(function () {
    Route::middleware('can:manage-settings')->group(function () {
        Route::get('/', [MessagingController::class, 'index'])->name('index');
        Route::get('compose', [MessagingController::class, 'compose'])->name('compose');
        Route::post('send', [MessagingController::class, 'send'])->name('send');
        Route::get('logs', [MessagingController::class, 'logs'])->name('logs');
        Route::get('settings', [MessagingController::class, 'settings'])->name('settings');
        Route::put('settings', [MessagingController::class, 'updateSettings'])->name('settings.update');
    });
});
