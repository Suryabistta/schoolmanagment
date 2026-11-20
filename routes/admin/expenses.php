<?php

use App\Http\Controllers\Admin\Expenses\ExpenseController;
use Illuminate\Support\Facades\Route;

/*
| School Expenses & Finance Routes (Tier 3).
| Guarded by module:expenses and can:manage-expenses.
*/

Route::middleware('module:expenses')->prefix('expenses')->name('expenses.')->group(function () {
    Route::middleware('can:manage-expenses')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('create', [ExpenseController::class, 'create'])->name('create');
        Route::post('/', [ExpenseController::class, 'store'])->name('store');

        Route::get('categories', [ExpenseController::class, 'categories'])->name('categories');
        Route::post('categories', [ExpenseController::class, 'storeCategory'])->name('categories.store');

        Route::get('summary', [ExpenseController::class, 'summary'])->name('summary');
    });
});
