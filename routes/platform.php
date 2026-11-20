<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Console\DashboardController;
use App\Http\Controllers\Console\SchoolController;
use App\Http\Controllers\Console\SchoolDomainController;
use App\Http\Controllers\Console\SchoolModuleController;
use Illuminate\Support\Facades\Route;

/*
| Platform console. Domain admin.{central_domain}, name prefix "console.".
| Only platform staff (users without a school) can sign in here.
*/

Route::get('robots.txt', [\App\Http\Controllers\Site\SeoController::class, 'consoleRobots'])->name('robots');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'active', 'platform'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('schools', SchoolController::class)->except(['destroy']);
    Route::put('schools/{school}/modules', [SchoolModuleController::class, 'update'])->name('schools.modules.update');
    Route::post('schools/{school}/domains', [SchoolDomainController::class, 'store'])->name('schools.domains.store');
    Route::post('schools/{school}/domains/{domain}/verify', [SchoolDomainController::class, 'verify'])->name('schools.domains.verify')->scopeBindings();
    Route::post('schools/{school}/domains/{domain}/primary', [SchoolDomainController::class, 'primary'])->name('schools.domains.primary')->scopeBindings();
    Route::delete('schools/{school}/domains/{domain}', [SchoolDomainController::class, 'destroy'])->name('schools.domains.destroy')->scopeBindings();
});
