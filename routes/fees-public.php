<?php

use App\Http\Controllers\Site\Fees\PayFeeController;
use App\Http\Middleware\ValidateSchoolSignature;
use Illuminate\Support\Facades\Route;

/*
| Public "pay your fee" pages (docs/08-FEES.md). Required from routes/web.php, so they run
| with the "web" + "tenant" middleware. Gateway return URLs are GET redirects from the payer's browser.
*/

Route::middleware('module:fees')->prefix('pay-fees')->name('fees.pay.')->group(function () {
    Route::get('/', [PayFeeController::class, 'show'])->name('show');
    Route::post('/', [PayFeeController::class, 'lookup'])->middleware('throttle:fee-lookup')->name('lookup');
    // From the mobile app: a short-lived signed link that already identifies the child. ValidateSchoolSignature:
    // a link the app made on the subdomain still opens after the redirect to the school's primary domain.
    Route::get('app/{student}', [PayFeeController::class, 'fromApp'])->middleware([ValidateSchoolSignature::class, 'throttle:20,1'])->name('app');
    Route::get('dues', [PayFeeController::class, 'dues'])->name('dues');
    Route::post('start/{gateway}', [PayFeeController::class, 'start'])->whereIn('gateway', ['esewa', 'khalti'])->middleware('throttle:20,1')->name('start');
    Route::get('return/{gateway}', [PayFeeController::class, 'callback'])->whereIn('gateway', ['esewa', 'khalti'])->middleware('throttle:30,1')->name('return');
    Route::get('failed/{gateway}', [PayFeeController::class, 'failed'])->whereIn('gateway', ['esewa', 'khalti'])->name('failed');
    // "We're confirming your payment": re-asks the gateway at most once a minute while it is pending.
    Route::get('status/{uuid}', [PayFeeController::class, 'status'])->whereUuid('uuid')->middleware('throttle:30,1')->name('status');
    Route::get('receipt/{uuid}', [PayFeeController::class, 'receipt'])->name('receipt');
    Route::post('forget', [PayFeeController::class, 'forget'])->name('forget');
});
