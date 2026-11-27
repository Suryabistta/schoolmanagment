<?php

use App\Http\Controllers\Admin\Messaging\MessagingController;
use Illuminate\Support\Facades\Route;

/*
| Nepal SMS & Messaging Gateway (Tier 2), docs/13-SMS.md.
| Guarded by module:messaging. Composing and sending: can:send-sms (school admins, and class teachers
| for their own sections); review and send are rate limited per person (their own counter, "sms-broadcast").
| Overview, delivery log and gateway settings: can:manage-settings.
*/

Route::middleware('module:messaging')->prefix('messaging')->name('messaging.')->group(function () {
    Route::middleware('can:send-sms')->group(function () {
        Route::get('compose', [MessagingController::class, 'compose'])->name('compose');
        Route::middleware('throttle:20,1,sms-broadcast')->group(function () {
            Route::post('preview', [MessagingController::class, 'preview'])->name('preview');
            Route::post('send', [MessagingController::class, 'send'])->name('send');
        });
    });

    Route::middleware('can:manage-settings')->group(function () {
        Route::get('/', [MessagingController::class, 'index'])->name('index');
        Route::get('logs', [MessagingController::class, 'logs'])->name('logs');
        Route::get('settings', [MessagingController::class, 'settings'])->name('settings');
        Route::put('settings', [MessagingController::class, 'updateSettings'])->name('settings.update');
    });
});
