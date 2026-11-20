<?php

use App\Http\Controllers\Admin\TeacherController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:team')->group(function () {
    Route::patch('teachers/{teacher}/active', [TeacherController::class, 'active'])->name('teachers.active');
    Route::patch('teachers/{teacher}/move', [TeacherController::class, 'move'])->name('teachers.move');
    Route::resource('teachers', TeacherController::class)->except('show');
});
