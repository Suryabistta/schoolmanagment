<?php

use App\Http\Controllers\Api\V1\DirectoryController;
use Illuminate\Support\Facades\Route;

/* Platform API on the console host: the shared app's school picker. */
Route::get('schools', DirectoryController::class)->name('schools');
