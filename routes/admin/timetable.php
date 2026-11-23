<?php

use App\Http\Controllers\Admin\Timetable\TimetableController;
use Illuminate\Support\Facades\Route;

/*
| Class Routine & Timetable Management (Tier 1 Academic).
| Guarded by module:timetable and can:view-students (manage-timetable for edits).
*/

Route::middleware('module:timetable')->prefix('timetable')->name('timetable.')->group(function () {
    Route::middleware('can:view-timetable')->group(function () {
        Route::get('/', [TimetableController::class, 'index'])->name('index');
        Route::get('teacher', [TimetableController::class, 'teacher'])->name('teacher');
        Route::get('print', [TimetableController::class, 'print'])->name('print');
    });

    Route::middleware('can:manage-timetable')->group(function () {
        Route::get('sections/{section}/edit', [TimetableController::class, 'edit'])->name('edit');
        Route::put('sections/{section}', [TimetableController::class, 'update'])->name('update');
    });
});
