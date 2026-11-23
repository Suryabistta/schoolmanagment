<?php

use App\Http\Controllers\Api\V1\DirectoryController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\HomeworkApiController;
use App\Http\Controllers\Api\V1\InquiryController;
use App\Http\Controllers\Api\V1\MobileAuthController;
use App\Http\Controllers\Api\V1\NewsController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PortalAccountsController;
use App\Http\Controllers\Api\V1\PortalAttendanceController;
use App\Http\Controllers\Api\V1\PortalChildController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Api\V1\PortalGateController;
use App\Http\Controllers\Api\V1\PortalLeaveController;
use App\Http\Controllers\Api\V1\PortalMessageController;
use App\Http\Controllers\Api\V1\PortalStaffController;
use App\Http\Controllers\Api\V1\SchoolController;
use App\Http\Controllers\Api\V1\TimetableApiController;
use Illuminate\Support\Facades\Route;

/*
| Public school API, v1 (read-only content + the two public forms). Prefix /api/v1, names "api.".
| Served on every host of the school; requires the "api" module. Each section also needs its own module.
| Documented in docs/04-API.md.
*/

Route::get('school', SchoolController::class)->name('school');
Route::get('schools', DirectoryController::class)->name('schools');
Route::get('home', HomeController::class)->name('home');
Route::get('notifications', [NotificationController::class, 'index'])->middleware('module:push')->name('notifications.index');

// Signed out of the app: always allowed, even if the school later switched the portal off.
Route::post('auth/logout', [MobileAuthController::class, 'logout'])->middleware('auth:sanctum')->name('auth.logout');

/*
| Signed-in mobile portal (the "portal" module). Tokens come from the central login (routes/api-platform.php)
| and only work on their own school's host. What each person may see: App\Services\Mobile\PortalAccess.
*/
Route::middleware(['auth:sanctum', 'module:portal'])->group(function () {
    Route::get('me', [PortalController::class, 'me'])->name('me');
    Route::get('portal/overview', [PortalController::class, 'overview'])->name('portal.overview');
    Route::get('portal/calendar', [PortalController::class, 'calendar'])->name('portal.calendar');
    Route::get('portal/notices', [PortalController::class, 'notices'])->name('portal.notices');
    Route::get('portal/notifications', [NotificationController::class, 'forMe'])->middleware('module:push')->name('portal.notifications');

    // A parent's child (?student=ID)
    Route::get('portal/attendance', [PortalChildController::class, 'attendance'])->name('portal.attendance');
    Route::get('portal/fees', [PortalChildController::class, 'fees'])->name('portal.fees');
    Route::get('portal/results', [PortalChildController::class, 'results'])->name('portal.results');
    Route::get('portal/transport', [PortalChildController::class, 'transport'])->name('portal.transport');
    Route::get('portal/library', [PortalChildController::class, 'library'])->name('portal.library');
    Route::get('portal/id-card', [PortalChildController::class, 'idCard'])->name('portal.id-card');
    Route::get('portal/exams', [PortalChildController::class, 'exams'])->name('portal.exams');
    Route::get('portal/hostel', [PortalChildController::class, 'hostel'])->name('portal.hostel');
    Route::get('portal/outpasses', [PortalChildController::class, 'outpasses'])->name('portal.outpasses');
    Route::get('portal/gate', [PortalGateController::class, 'index'])->name('portal.gate');
    Route::post('portal/gate/{outpass}', [PortalGateController::class, 'step'])->middleware('throttle:60,1')->name('portal.gate.step');

    // Leave requests (parents for their children, staff for themselves; class teachers/admins decide)
    Route::middleware('module:attendance')->group(function () {
        Route::get('portal/leave', [PortalLeaveController::class, 'index'])->name('portal.leave.index');
        Route::post('portal/leave', [PortalLeaveController::class, 'store'])->middleware('throttle:20,1')->name('portal.leave.store');
        Route::post('portal/leave/{leave}/cancel', [PortalLeaveController::class, 'cancel'])->name('portal.leave.cancel');
        Route::post('portal/leave/{leave}/decision', [PortalLeaveController::class, 'decide'])->name('portal.leave.decide');
    });

    // Staff: exam marks entry
    Route::middleware('module:exams')->group(function () {
        Route::get('portal/marks/options', [PortalStaffController::class, 'marksOptions'])->name('portal.marks.options');
        Route::get('portal/marks', [PortalStaffController::class, 'marks'])->name('portal.marks');
        Route::put('portal/marks', [PortalStaffController::class, 'saveMarks'])->middleware('throttle:60,1')->name('portal.marks.save');
    });

    // Accountants/admins: money overview
    Route::get('portal/accounts', [PortalStaffController::class, 'accounts'])->middleware('module:fees')->name('portal.accounts');
    Route::get('portal/accounts/defaulters', [PortalAccountsController::class, 'defaulters'])->middleware('module:fees')->name('portal.accounts.defaulters');
    Route::get('portal/accounts/collections', [PortalAccountsController::class, 'collections'])->middleware('module:fees')->name('portal.accounts.collections');
    Route::post('portal/accounts/payments/{payment}/decision', [PortalAccountsController::class, 'decide'])->middleware(['module:fees', 'throttle:30,1'])->name('portal.accounts.decide');

    // Parent ↔ teacher messages
    Route::get('portal/messages', [PortalMessageController::class, 'index'])->name('portal.messages.index');
    Route::post('portal/messages', [PortalMessageController::class, 'store'])->middleware('throttle:20,1')->name('portal.messages.store');
    Route::get('portal/broadcast', [PortalMessageController::class, 'broadcastSections'])->name('portal.broadcast.sections');
    Route::post('portal/broadcast', [PortalMessageController::class, 'broadcast'])->middleware('throttle:10,1')->name('portal.broadcast');
    Route::get('portal/messages/contacts', [PortalMessageController::class, 'contacts'])->name('portal.messages.contacts');
    Route::get('portal/messages/{conversation}', [PortalMessageController::class, 'show'])->name('portal.messages.show');
    Route::post('portal/messages/{conversation}', [PortalMessageController::class, 'reply'])->middleware('throttle:30,1')->name('portal.messages.reply');

    // Staff: own payslips
    Route::get('portal/payslips', [PortalStaffController::class, 'payslips'])->name('portal.payslips');

    // Roll call (teachers, school admins)
    Route::get('portal/roll-call', [PortalAttendanceController::class, 'sections'])->name('portal.roll-call.index');
    Route::get('portal/roll-call/{section}', [PortalAttendanceController::class, 'show'])->name('portal.roll-call.show');
    Route::put('portal/roll-call/{section}', [PortalAttendanceController::class, 'update'])->middleware('throttle:30,1')->name('portal.roll-call.update');

    // Class-level homework and timetable: signed-in only, limited to the user's own classes.
    Route::middleware('module:homework')->group(function () {
        Route::get('homework/options', [PortalStaffController::class, 'homeworkOptions'])->name('homework.options');
        Route::post('homework', [PortalStaffController::class, 'storeHomework'])->middleware('throttle:30,1')->name('homework.store');
        Route::get('homework', [HomeworkApiController::class, 'index'])->name('homework.index');
        Route::get('homework/{homework}', [HomeworkApiController::class, 'show'])->name('homework.show');
    });
    Route::get('timetable', [TimetableApiController::class, 'index'])->middleware('module:timetable')->name('timetable.index');
});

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

Route::middleware('throttle:public-forms')->group(function () {
    Route::post('admission-inquiries', [InquiryController::class, 'admission'])->middleware('module:admissions')->name('inquiries.admission');
    Route::post('contact', [InquiryController::class, 'contact'])->name('inquiries.contact');
});
