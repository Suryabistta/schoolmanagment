<?php

use App\Http\Controllers\Admin\NoticeController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:notices')->group(function () {
    Route::patch('notices/{notice}/status', [NoticeController::class, 'status'])->name('notices.status');
    Route::resource('notices', NoticeController::class)->except('show');
});
