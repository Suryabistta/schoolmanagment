<?php

use App\Http\Controllers\Admin\Fees\ChargeController;
use App\Http\Controllers\Admin\Fees\CollectController;
use App\Http\Controllers\Admin\Fees\FeeDiscountController;
use App\Http\Controllers\Admin\Fees\FeeHeadController;
use App\Http\Controllers\Admin\Fees\FeeInvoiceController;
use App\Http\Controllers\Admin\Fees\FeeReportController;
use App\Http\Controllers\Admin\Fees\FeeSettingsController;
use App\Http\Controllers\Admin\Fees\FeeStructureController;
use App\Http\Controllers\Admin\Fees\OnlinePaymentController;
use App\Http\Controllers\Admin\Fees\ReceiptController;
use Illuminate\Support\Facades\Route;

/*
| Fees module (docs/08-FEES.md). Accountants and school admins ("manage-fees");
| settings (including the school's receipt paper), cancellations, receipt approvals, cash hand-over,
| advance refunds, removing a charge and acting on online payments to check are admin-only ("administer-fees").
*/

Route::middleware(['module:fees', 'can:manage-fees'])->prefix('fees')->name('fees.')->group(function () {
    // Counter collection (the main daily flow).
    Route::get('/', [CollectController::class, 'index'])->name('index');
    Route::get('collect/{student}', [CollectController::class, 'show'])->name('collect');
    Route::post('collect/{student}', [CollectController::class, 'store'])->name('collect.store');
    Route::post('collect/{student}/apply-advance', [CollectController::class, 'applyAdvance'])->name('collect.apply-advance');

    Route::get('receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('receipts/{payment}', [ReceiptController::class, 'show'])->name('receipts.show');
    Route::get('receipts/{payment}/print', [ReceiptController::class, 'print'])->name('receipts.print');
    // The collector's own paper choice (the school's default is in settings).
    Route::post('receipts/{payment}/paper', [ReceiptController::class, 'paper'])->name('receipts.paper');

    // One-off charges (exam form, uniform, tour, fine) for a student or a whole section.
    Route::get('charges', [ChargeController::class, 'index'])->name('charges.index');
    Route::post('charges', [ChargeController::class, 'store'])->name('charges.store');

    Route::resource('heads', FeeHeadController::class)->except('show')->parameters(['heads' => 'feeHead']);
    Route::get('structures', [FeeStructureController::class, 'edit'])->name('structures.edit');
    Route::put('structures', [FeeStructureController::class, 'update'])->name('structures.update');
    Route::get('discounts', [FeeDiscountController::class, 'index'])->name('discounts.index');
    Route::post('discounts', [FeeDiscountController::class, 'store'])->name('discounts.store');
    Route::delete('discounts/{feeDiscount}', [FeeDiscountController::class, 'destroy'])->name('discounts.destroy');

    Route::get('invoices', [FeeInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/generate', [FeeInvoiceController::class, 'create'])->name('invoices.create');
    Route::post('invoices/generate', [FeeInvoiceController::class, 'store'])->name('invoices.store');
    Route::get('invoices/runs/{run}', [FeeInvoiceController::class, 'run'])->name('invoices.runs.show');
    Route::get('invoices/{invoice}', [FeeInvoiceController::class, 'show'])->name('invoices.show');

    Route::get('reports/dues', [FeeReportController::class, 'dues'])->name('reports.dues');
    Route::get('reports/collection', [FeeReportController::class, 'collection'])->name('reports.collection');
    Route::get('reports/cash-book', [FeeReportController::class, 'cashBook'])->name('reports.cash-book');

    Route::middleware('can:administer-fees')->group(function () {
        Route::post('receipts/{payment}/cancel', [ReceiptController::class, 'cancel'])->name('receipts.cancel');
        Route::post('receipts/{payment}/approve', [ReceiptController::class, 'approve'])->name('receipts.approve');
        Route::post('receipts/{payment}/reject', [ReceiptController::class, 'reject'])->name('receipts.reject');
        Route::post('collect/{student}/refund', [CollectController::class, 'refund'])->name('collect.refund');
        Route::delete('charges/{invoice}', [ChargeController::class, 'destroy'])->name('charges.destroy');
        // "Online payments to check" on the receipts page: ask the gateway again, settle the confirmed amount, or close as failed.
        Route::post('online-payments/{onlinePayment}/recheck', [OnlinePaymentController::class, 'recheck'])->middleware('throttle:20,1')->name('online.recheck');
        Route::post('online-payments/{onlinePayment}/settle', [OnlinePaymentController::class, 'settle'])->middleware('throttle:20,1')->name('online.settle');
        Route::post('online-payments/{onlinePayment}/fail', [OnlinePaymentController::class, 'fail'])->name('online.fail');
        Route::post('reports/cash-book/hand-over', [FeeReportController::class, 'handOver'])->name('reports.hand-over');
        Route::get('settings', [FeeSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [FeeSettingsController::class, 'update'])->name('settings.update');
    });
});
