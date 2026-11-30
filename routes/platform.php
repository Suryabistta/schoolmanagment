<?php

use App\Http\Controllers\Auth\LocaleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Console\AnnouncementController;
use App\Http\Controllers\Console\DashboardController;
use App\Http\Controllers\Console\SchoolClosureController;
use App\Http\Controllers\Console\SchoolController;
use App\Http\Controllers\Console\SchoolDataExportController;
use App\Http\Controllers\Console\SchoolDomainController;
use App\Http\Controllers\Console\SchoolInvoiceController;
use App\Http\Controllers\Console\SchoolModuleController;
use App\Http\Controllers\Console\SupportAccessController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Support\Facades\Route;

/*
| Platform console. Domain admin.{central_domain}, name prefix "console.".
| Only platform staff (users without a school) can sign in here.
*/

Route::get('robots.txt', [SeoController::class, 'consoleRobots'])->name('robots');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('two-factor-challenge', [LoginController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [LoginController::class, 'verifyChallenge'])->middleware('throttle:login');
    Route::get('forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'active', 'platform', SetUserLocale::class])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::put('locale', LocaleController::class)->name('locale.update');

    // Two-factor sign-in is required here: until it is set up, these are the only console pages.
    Route::get('two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('two-factor', [TwoFactorController::class, 'store'])->middleware('throttle:10,1')->name('two-factor.store');
    Route::delete('two-factor', [TwoFactorController::class, 'destroy'])->middleware('throttle:10,1')->name('two-factor.destroy');
});

Route::middleware(['auth', 'active', 'platform', 'two-factor', SetUserLocale::class])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('schools', SchoolController::class)->except(['destroy']);
    Route::post('schools/{school}/support', SupportAccessController::class)->middleware('throttle:10,1')->name('schools.support');
    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    Route::post('schools/{school}/invoices', [SchoolInvoiceController::class, 'store'])->name('schools.invoices.store');
    Route::post('schools/{school}/invoices/{invoice}/pay', [SchoolInvoiceController::class, 'pay'])->name('schools.invoices.pay')->scopeBindings();
    Route::post('schools/{school}/invoices/{invoice}/void', [SchoolInvoiceController::class, 'void'])->name('schools.invoices.void')->scopeBindings();
    Route::get('schools/{school}/invoices/{invoice}/pdf', [SchoolInvoiceController::class, 'pdf'])->name('schools.invoices.pdf')->scopeBindings();
    Route::put('schools/{school}/modules', [SchoolModuleController::class, 'update'])->name('schools.modules.update');
    Route::post('schools/{school}/domains', [SchoolDomainController::class, 'store'])->name('schools.domains.store');
    Route::post('schools/{school}/domains/{domain}/verify', [SchoolDomainController::class, 'verify'])->name('schools.domains.verify')->scopeBindings();
    Route::post('schools/{school}/domains/{domain}/primary', [SchoolDomainController::class, 'primary'])->name('schools.domains.primary')->scopeBindings();
    Route::delete('schools/{school}/domains/{domain}', [SchoolDomainController::class, 'destroy'])->name('schools.domains.destroy')->scopeBindings();

    // Data lifecycle (docs/03-SAAS-ARCHITECTURE.md §11): whole-school export, closing and reopening.
    Route::post('schools/{school}/exports', [SchoolDataExportController::class, 'store'])->middleware('throttle:5,1')->name('schools.exports.store');
    // Short-lived signed link made on the school's page; only the platform user who asked may use it.
    Route::get('schools/{school}/exports/{export}/download', [SchoolDataExportController::class, 'download'])
        ->whereNumber('export')->middleware(['signed:relative', 'throttle:20,1'])->name('schools.exports.download');
    Route::post('schools/{school}/close', [SchoolClosureController::class, 'store'])->middleware('throttle:10,1')->name('schools.close');
    Route::delete('schools/{school}/close', [SchoolClosureController::class, 'destroy'])->name('schools.reopen');
});
