<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SupportSessionController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LocaleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Middleware\RequireOwnPassword;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Support\Facades\Route;

/*
| Admin routes. Prefix "/admin", name "admin.", "web" middleware (see bootstrap/app.php).
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('two-factor-challenge', [LoginController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [LoginController::class, 'verifyChallenge'])->middleware('throttle:login');

    Route::get('forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')->name('password.update');
});

// "Set your password" link from an invitation (App\Services\AccountInvitations). Checked in the controller
// (the same check as ValidateSchoolSignature: valid on every host of the school, then the single-use
// fingerprint), so an old or used link shows a friendly page instead of a bare 403.
Route::get('invitation/{user}', [InvitationController::class, 'show'])->middleware('throttle:20,1')->name('invitation.show');
Route::post('invitation/{user}', [InvitationController::class, 'store'])->middleware('throttle:10,1')->name('invitation.store');

// Platform support access: one-time signed link from the console (relative signature: the console makes it for this host).
Route::get('support/enter/{user}', [SupportSessionController::class, 'enter'])
    ->middleware(['signed:relative', 'throttle:10,1'])->name('support.enter');

// "support": a platform support session is read-only and ends after 30 minutes.
// RequireOwnPassword: an account signed in with a temporary password picks its own first.
Route::middleware(['auth', 'active', 'support', RequireOwnPassword::class, SetUserLocale::class])->group(function () {
    Route::post('support/end', [SupportSessionController::class, 'end'])->name('support.end');
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::put('locale', LocaleController::class)->name('locale.update');
    Route::get('/', DashboardController::class)->name('dashboard');

    // One file per admin area (routes/admin/*.php), each guarded by its module middleware.
    foreach (glob(__DIR__.'/admin/*.php') as $file) {
        require $file;
    }

    Route::middleware('can:manage-settings')->group(function () {
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});
