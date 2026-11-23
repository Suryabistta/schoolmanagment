<?php

use App\Http\Controllers\Admin\Payroll\MyPayslipController;
use App\Http\Controllers\Admin\Payroll\PayrollController;
use Illuminate\Support\Facades\Route;

/*
| Staff Payroll & Payslips Routes (Tier 4).
| Guarded by module:payroll and can:manage-payroll.
*/

Route::middleware('module:payroll')->prefix('payroll')->name('payroll.')->group(function () {
    // Every staff member: their own payslips only.
    Route::middleware('can:view-own-payslips')->group(function () {
        Route::get('mine', [MyPayslipController::class, 'index'])->name('mine');
        Route::get('mine/{payroll}', [MyPayslipController::class, 'show'])->name('mine.show');
    });

    Route::middleware('can:manage-payroll')->group(function () {
        Route::get('/', [PayrollController::class, 'index'])->name('index');
        Route::post('generate', [PayrollController::class, 'generate'])->name('generate');
        Route::post('{payroll}/pay', [PayrollController::class, 'markPaid'])->name('pay');
        Route::get('{payroll}/payslip', [PayrollController::class, 'payslip'])->name('payslip');

        Route::get('structures', [PayrollController::class, 'structures'])->name('structures');
        Route::get('structures/{staff}/edit', [PayrollController::class, 'editStructure'])->name('structures.edit');
        Route::put('structures/{staff}', [PayrollController::class, 'updateStructure'])->name('structures.update');
    });
});
