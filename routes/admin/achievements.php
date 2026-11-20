<?php

use App\Http\Controllers\Admin\AchievementController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:achievements')->group(function () {
    Route::patch('achievements/{achievement}/status', [AchievementController::class, 'status'])->name('achievements.status');
    Route::patch('achievements/{achievement}/move', [AchievementController::class, 'move'])->name('achievements.move');
    Route::resource('achievements', AchievementController::class)->except('show');
});
