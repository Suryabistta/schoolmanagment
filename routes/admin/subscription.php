<?php

use App\Http\Controllers\Admin\SubscriptionController;
use Illuminate\Support\Facades\Route;

/* Plan, trial and platform invoices (read-only, school admins). */
Route::middleware('can:manage-settings')->group(function () {
    Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription');
    Route::get('subscription/invoices/{invoice}', [SubscriptionController::class, 'pdf'])->name('subscription.pdf');
});
