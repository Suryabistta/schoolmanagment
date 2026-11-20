<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\InquiryController;
use App\Http\Controllers\Api\V1\NewsController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\SchoolController;
use Illuminate\Support\Facades\Route;

/*
| Public school API, v1 (read-only content + the two public forms). Prefix /api/v1, names "api.".
| Served on every host of the school; requires the "api" module. Each section also needs its own module.
| Documented in docs/04-API.md.
*/

Route::get('school', SchoolController::class)->name('school');
Route::get('schools', \App\Http\Controllers\Api\V1\DirectoryController::class)->name('schools');
Route::get('home', HomeController::class)->name('home');
Route::get('portal/overview', [\App\Http\Controllers\Api\V1\PortalApiController::class, 'overview'])->name('portal.overview');
Route::post('portal/login', [\App\Http\Controllers\Api\V1\PortalApiController::class, 'login'])->name('portal.login');

Route::middleware('module:notices')->group(function () {
    Route::get('notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::get('notices/{slug}', [NoticeController::class, 'show'])->name('notices.show');
});
Route::middleware('module:news')->group(function () {
    Route::get('news', [NewsController::class, 'index'])->name('news.index');
    Route::get('news/{slug}', [NewsController::class, 'show'])->name('news.show');
});
Route::middleware('module:events')->group(function () {
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{slug}', [EventController::class, 'show'])->name('events.show');
});
Route::middleware('module:gallery')->group(function () {
    Route::get('gallery', [GalleryController::class, 'index'])->name('gallery.index');
    Route::get('gallery/{slug}', [GalleryController::class, 'show'])->name('gallery.show');
});

Route::middleware('module:homework')->group(function () {
    Route::get('homework', [\App\Http\Controllers\Api\V1\HomeworkApiController::class, 'index'])->name('homework.index');
    Route::get('homework/{homework}', [\App\Http\Controllers\Api\V1\HomeworkApiController::class, 'show'])->name('homework.show');
});

Route::middleware('module:timetable')->group(function () {
    Route::get('timetable', [\App\Http\Controllers\Api\V1\TimetableApiController::class, 'index'])->name('timetable.index');
});

Route::middleware('throttle:public-forms')->group(function () {
    Route::post('admission-inquiries', [InquiryController::class, 'admission'])->middleware('module:admissions')->name('inquiries.admission');
    Route::post('contact', [InquiryController::class, 'contact'])->name('inquiries.contact');
});
