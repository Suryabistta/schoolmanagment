<?php

use App\Http\Controllers\Api\V1\DirectoryController;
use App\Http\Controllers\Api\V1\MobileAuthController;
use Illuminate\Support\Facades\Route;

/* Platform API on the console host: the shared app's school picker. */
Route::get('schools', DirectoryController::class)->name('schools');

// Central mobile sign-in: the account decides the school, so the app never asks which school.
Route::post('auth/login', [MobileAuthController::class, 'login'])->middleware('throttle:20,1')->name('auth.login');
