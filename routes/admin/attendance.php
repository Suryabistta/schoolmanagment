<?php

use App\Http\Controllers\Admin\Attendance\HolidayController;
use App\Http\Controllers\Admin\Attendance\RegisterController;
use App\Http\Controllers\Admin\Attendance\SectionAttendanceController;
use App\Http\Controllers\Admin\Attendance\StaffAttendanceController;
use Illuminate\Support\Facades\Route;

/*
| Attendance (docs/06-ATTENDANCE.md). Section-level access (teacher = own sections,
| accountant = read-only) is enforced in the controllers through AttendanceService + Roster.
*/

Route::middleware('module:attendance')->prefix('attendance')->name('attendance.')->group(function () {
    Route::middleware('can:view-students')->group(function () {
        Route::get('/', [SectionAttendanceController::class, 'index'])->name('index');
        Route::get('sections/{section}', [SectionAttendanceController::class, 'edit'])->name('sections.edit');
        Route::put('sections/{section}', [SectionAttendanceController::class, 'update'])->name('sections.update');
        Route::get('register', [RegisterController::class, 'show'])->name('register');
        Route::get('register/export', [RegisterController::class, 'export'])->name('register.export');
    });

    Route::middleware('can:manage-school-structure')->group(function () {
        Route::get('holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('holidays', [HolidayController::class, 'store'])->name('holidays.store');
        Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
    });

    Route::middleware(['module:staff', 'can:manage-staff'])->group(function () {
        Route::get('staff', [StaffAttendanceController::class, 'edit'])->name('staff.edit');
        Route::put('staff', [StaffAttendanceController::class, 'update'])->name('staff.update');
    });
});
