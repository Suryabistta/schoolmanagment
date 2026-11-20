<?php

use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\StatisticController;
use Illuminate\Support\Facades\Route;

Route::get('homepage', [HomepageController::class, 'index'])->name('homepage.index');
Route::put('homepage', [HomepageController::class, 'update'])->name('homepage.update');

Route::prefix('homepage')->name('homepage.')->group(function () {
    Route::patch('slides/{slide}/move', [HeroSlideController::class, 'move'])->name('slides.move');
    Route::resource('slides', HeroSlideController::class)->except(['index', 'show']);

    Route::patch('statistics/{statistic}/move', [StatisticController::class, 'move'])->name('statistics.move');
    Route::resource('statistics', StatisticController::class)->except(['index', 'show']);
});
