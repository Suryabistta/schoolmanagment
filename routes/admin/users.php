<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

// Every signed-in staff member: their own account.
Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');
// Optional two-factor sign-in for school staff (required on the console, see routes/platform.php).
Route::get('profile/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
Route::post('profile/two-factor', [TwoFactorController::class, 'store'])->middleware('throttle:10,1')->name('two-factor.store');
Route::delete('profile/two-factor', [TwoFactorController::class, 'destroy'])->middleware('throttle:10,1')->name('two-factor.destroy');

// School admins only.
Route::middleware('can:manage-users')->group(function () {
    Route::post('users/{user}/send-reset', [UserController::class, 'sendReset'])->name('users.send-reset');
    Route::post('users/{user}/invite', [UserController::class, 'invite'])->middleware('throttle:10,1')->name('users.invite');
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
});

Route::get('activity', AuditLogController::class)->middleware('can:view-audit-log')->name('audit-logs.index');

// First sign-in with a temporary password: choose your own (see App\Http\Middleware\RequireOwnPassword).
Route::get('password/change', [NewPasswordController::class, 'edit'])->name('password.change');
Route::put('password/change', [NewPasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.change.update');
