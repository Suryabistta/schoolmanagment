<?php

use App\Http\Controllers\Admin\PageController;
use Illuminate\Support\Facades\Route;

// Pages are part of the core "website" module, so no module middleware.
Route::patch('pages/{page}/status', [PageController::class, 'status'])->name('pages.status');
Route::patch('pages/{page}/move', [PageController::class, 'move'])->name('pages.move');
Route::resource('pages', PageController::class)->except('show');
