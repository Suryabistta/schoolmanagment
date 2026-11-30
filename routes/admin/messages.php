<?php

use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PrivateMediaController;
use Illuminate\Support\Facades\Route;

/* Parent ↔ teacher messages (teachers; admins read-only), the "chat" module. Rules: ConversationService. */
Route::middleware(['module:chat', 'can:use-messages'])->prefix('messages')->name('messages.')->group(function () {
    Route::get('/', [MessageController::class, 'index'])->name('index');
    Route::get('{conversation}', [MessageController::class, 'show'])->name('show');
    Route::post('{conversation}', [MessageController::class, 'reply'])->middleware('throttle:30,1')->name('reply');
    Route::get('{conversation}/photos/{message}', [PrivateMediaController::class, 'messagePhoto'])->scopeBindings()->name('photo');
});
