<?php

use App\Http\Controllers\Admin\Payroll\MyPayslipController;
use App\Http\Controllers\Admin\Payroll\PayrollController;
use App\Http\Controllers\Admin\Payroll\PayrollReportController;
use App\Http\Controllers\Admin\Payroll\PayrollSettingsController;
use Illuminate\Support\Facades\Route;

/*
| Staff Payroll & Payslips Routes (Tier 4).
| Guarded by module:payroll and can:manage-payroll (docs/12-PAYROLL-AND-EXPENSES.md).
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
        Route::post('regenerate', [PayrollController::class, 'regenerate'])->name('regenerate');

        Route::get('bank-sheet/export', [PayrollReportController::class, 'bankSheet'])->name('bank-sheet.export');
        Route::get('ssf', [PayrollReportController::class, 'ssf'])->name('ssf');

        Route::get('settings', [PayrollSettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [PayrollSettingsController::class, 'update'])->name('settings.update');

        Route::get('structures', [PayrollController::class, 'structures'])->name('structures');
        Route::get('structures/{staff}/edit', [PayrollController::class, 'editStructure'])->name('structures.edit');
        Route::put('structures/{staff}', [PayrollController::class, 'updateStructure'])->name('structures.update');

        Route::post('{payroll}/pay', [PayrollController::class, 'markPaid'])->whereNumber('payroll')->name('pay');
        Route::get('{payroll}/payslip', [PayrollController::class, 'payslip'])->whereNumber('payroll')->name('payslip');
        Route::get('{payroll}/edit', [PayrollController::class, 'edit'])->whereNumber('payroll')->name('edit');
        Route::put('{payroll}', [PayrollController::class, 'update'])->whereNumber('payroll')->name('update');
    });
});
