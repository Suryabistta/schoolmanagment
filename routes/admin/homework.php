<?php

use App\Http\Controllers\Admin\Homework\HomeworkController;
use App\Http\Controllers\Admin\PrivateMediaController;
use Illuminate\Support\Facades\Route;

/*
| Daily Homework & Digital Diary (Tier 1 Academic).
| Guarded by module:homework and can:view-students (manage-homework for assigning/editing).
*/

Route::middleware('module:homework')->prefix('homework')->name('homework.')->group(function () {
    Route::middleware('can:manage-homework')->group(function () {
        Route::get('create/new', [HomeworkController::class, 'create'])->name('create');
        Route::post('/', [HomeworkController::class, 'store'])->name('store');
        Route::get('{homework}/edit', [HomeworkController::class, 'edit'])->name('edit');
        Route::put('{homework}', [HomeworkController::class, 'update'])->name('update');
        Route::delete('{homework}', [HomeworkController::class, 'destroy'])->name('destroy');
        Route::post('{homework}/toggle-status', [HomeworkController::class, 'toggleStatus'])->name('toggle-status');
    });

    Route::middleware('can:view-students')->group(function () {
        Route::get('/', [HomeworkController::class, 'index'])->name('index');
        Route::get('{homework}', [HomeworkController::class, 'show'])->name('show');
        Route::get('{homework}/attachment', [PrivateMediaController::class, 'homeworkAttachment'])->name('attachment');
    });
});
