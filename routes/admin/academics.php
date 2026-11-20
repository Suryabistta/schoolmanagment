<?php

use App\Http\Controllers\Admin\AcademicProgramController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:academics')->group(function () {
    Route::patch('academic-programs/{academic_program}/status', [AcademicProgramController::class, 'status'])->name('academic-programs.status');
    Route::patch('academic-programs/{academic_program}/move', [AcademicProgramController::class, 'move'])->name('academic-programs.move');
    Route::resource('academic-programs', AcademicProgramController::class)->except('show');
});
