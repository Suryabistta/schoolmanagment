<?php

use App\Http\Controllers\Admin\AnalyticsController;
use Illuminate\Support\Facades\Route;

/* School analytics (school admins). */
Route::get('analytics', AnalyticsController::class)->middleware('can:view-analytics')->name('analytics');
