<?php

use App\Http\Controllers\Admin\Library\LibraryController;
use Illuminate\Support\Facades\Route;

/*
| Library Management Routes (Tier 3).
| Guarded by module:library and can:manage-library.
*/

Route::middleware('module:library')->prefix('library')->name('library.')->group(function () {
    Route::middleware('can:manage-library')->group(function () {
        Route::get('/', [LibraryController::class, 'index'])->name('index');
        Route::get('create', [LibraryController::class, 'create'])->name('create');
        Route::post('/', [LibraryController::class, 'store'])->name('store');
        Route::get('{book}/edit', [LibraryController::class, 'edit'])->name('edit');
        Route::put('{book}', [LibraryController::class, 'update'])->name('update');
        Route::delete('{book}', [LibraryController::class, 'destroy'])->name('destroy');

        Route::get('issues/list', [LibraryController::class, 'issues'])->name('issues');
        Route::get('issues/create', [LibraryController::class, 'createIssue'])->name('issues.create');
        Route::post('issues', [LibraryController::class, 'storeIssue'])->name('issues.store');
        Route::post('issues/{issue}/return', [LibraryController::class, 'returnBook'])->name('issues.return');
    });
});
