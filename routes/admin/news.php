<?php

use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\NewsController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:news')->group(function () {
    Route::get('news/{news}/preview', [NewsController::class, 'preview'])->name('news.preview');
    Route::patch('news/{news}/status', [NewsController::class, 'status'])->name('news.status');
    Route::resource('news', NewsController::class)->except('show')->parameters(['news' => 'news']);

    Route::get('news-categories', [NewsCategoryController::class, 'index'])->name('news-categories.index');
    Route::post('news-categories', [NewsCategoryController::class, 'store'])->name('news-categories.store');
    Route::put('news-categories/{category}', [NewsCategoryController::class, 'update'])->name('news-categories.update');
    Route::delete('news-categories/{category}', [NewsCategoryController::class, 'destroy'])->name('news-categories.destroy');
});
