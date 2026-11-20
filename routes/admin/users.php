<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Every signed-in staff member: their own account.
Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');

// School admins only.
Route::middleware('can:manage-users')->group(function () {
    Route::post('users/{user}/send-reset', [UserController::class, 'sendReset'])->name('users.send-reset');
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
});

Route::get('activity', AuditLogController::class)->middleware('can:view-audit-log')->name('audit-logs.index');
