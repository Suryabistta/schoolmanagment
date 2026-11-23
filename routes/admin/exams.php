<?php

use App\Http\Controllers\Admin\Exams\AssignmentController;
use App\Http\Controllers\Admin\Exams\ExamController;
use App\Http\Controllers\Admin\Exams\ExamTermController;
use App\Http\Controllers\Admin\Exams\MarkController;
use App\Http\Controllers\Admin\Exams\ResultController;
use App\Http\Controllers\Admin\Exams\RoutineController;
use App\Http\Controllers\Admin\Exams\SubjectController;
use Illuminate\Support\Facades\Route;

/*
| Exams & results (docs/07-EXAMS.md), "exams" module.
| Admins manage subjects, terms, assignments, results and publishing; teachers enter marks
| for the subjects and sections assigned to them (ExamAccess).
*/

Route::middleware('module:exams')->prefix('exams')->name('exams.')->group(function () {
    Route::middleware('can:enter-marks')->group(function () {
        Route::get('/', [ExamController::class, 'index'])->name('index');
        Route::get('marks', [MarkController::class, 'edit'])->name('marks.edit');
        Route::put('marks', [MarkController::class, 'update'])->name('marks.update');
    });

    Route::middleware('can:manage-exams')->group(function () {
        Route::resource('subjects', SubjectController::class)->except('show');
        Route::post('terms/{term}/publish', [ExamTermController::class, 'publish'])->name('terms.publish');
        Route::delete('terms/{term}/publish', [ExamTermController::class, 'unpublish'])->name('terms.unpublish');
        Route::resource('terms', ExamTermController::class)->except('show');
        Route::get('routine', [RoutineController::class, 'edit'])->name('routine.edit');
        Route::put('routine/{term}/{class}', [RoutineController::class, 'update'])->name('routine.update');
        Route::post('routine/{term}/publish', [RoutineController::class, 'publish'])->name('routine.publish');
        Route::delete('routine/{term}/publish', [RoutineController::class, 'unpublish'])->name('routine.unpublish');
        Route::get('routine/{term}/admit-cards/{section}', [RoutineController::class, 'admitCards'])->name('routine.admit-cards');
        Route::get('assignments', [AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('assignments/{section}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::get('results', [ResultController::class, 'index'])->name('results.index');
        Route::get('results/export', [ResultController::class, 'export'])->name('results.export');
        Route::get('results/marksheets', [ResultController::class, 'marksheets'])->name('results.marksheets');
        Route::get('results/marksheets/{enrollment}', [ResultController::class, 'marksheet'])->name('results.marksheet');
    });
});
