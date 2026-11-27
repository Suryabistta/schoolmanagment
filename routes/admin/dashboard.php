<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GlobalSearchController;
use Illuminate\Support\Facades\Route;

/*
| Dashboard extras: hiding the getting-started list, and the search box in the top bar.
| (The dashboard itself is routes/admin.php "admin.dashboard".)
*/

Route::post('onboarding/dismiss', [DashboardController::class, 'dismissChecklist'])->middleware('can:manage-settings')->name('onboarding.dismiss');

// Results depend on what the user may see (students via the Roster, staff and guardians for admins only).
Route::get('search', GlobalSearchController::class)->middleware('throttle:60,1')->name('search');
