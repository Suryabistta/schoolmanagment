<?php

use App\Http\Controllers\Admin\EventController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:events')->group(function () {
    Route::patch('events/{event}/status', [EventController::class, 'status'])->name('events.status');
    Route::resource('events', EventController::class)->except('show');
});
