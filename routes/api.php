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
use App\Http\Controllers\Api\V1\PortalAdminController;
use App\Http\Controllers\Api\V1\PortalAdminInboxController;
use App\Http\Controllers\Api\V1\PortalAdminPeopleController;
use App\Http\Controllers\Api\V1\PortalAttendanceController;
use App\Http\Controllers\Api\V1\PortalChildController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Api\V1\PortalEventController;
use App\Http\Controllers\Api\V1\PortalFeeCollectController;
use App\Http\Controllers\Api\V1\PortalGateController;
use App\Http\Controllers\Api\V1\PortalHomeworkSubmissionController;
use App\Http\Controllers\Api\V1\PortalLeaveController;
use App\Http\Controllers\Api\V1\PortalMeetingController;
use App\Http\Controllers\Api\V1\PortalMessageController;
use App\Http\Controllers\Api\V1\PortalSlipController;
use App\Http\Controllers\Api\V1\PortalSmsController;
use App\Http\Controllers\Api\V1\PortalStaffAttendanceController;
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
    // Accountants/admins: take a fee at the counter or an event (the web counter's rules; request_id makes retries safe)
    Route::get('portal/accounts/collect/{student}', [PortalFeeCollectController::class, 'show'])->whereNumber('student')->middleware('module:fees')->name('portal.accounts.collect.show');
    Route::post('portal/accounts/collect/{student}', [PortalFeeCollectController::class, 'store'])->whereNumber('student')->middleware(['module:fees', 'throttle:30,1'])->name('portal.accounts.collect.store');

    // School admins: dashboard, people, attendance, inquiries and notices (each endpoint checks its own module)
    Route::prefix('portal/admin')->name('portal.admin.')->group(function () {
        Route::get('home', [PortalAdminController::class, 'home'])->name('home');
        Route::get('attendance', [PortalAdminController::class, 'attendance'])->name('attendance');
        Route::get('students', [PortalAdminPeopleController::class, 'students'])->name('students');
        Route::get('students/{student}', [PortalAdminPeopleController::class, 'student'])->whereNumber('student')->name('students.show');
        Route::get('staff', [PortalAdminPeopleController::class, 'staff'])->name('staff');
        Route::get('inquiries', [PortalAdminInboxController::class, 'inquiries'])->name('inquiries');
        Route::put('inquiries/{type}/{id}', [PortalAdminInboxController::class, 'updateInquiry'])
            ->whereIn('type', ['admission', 'contact'])->whereNumber('id')->middleware('throttle:30,1')->name('inquiries.update');
        Route::get('notice-options', [PortalAdminInboxController::class, 'noticeOptions'])->name('notices.options');
        Route::post('notices', [PortalAdminInboxController::class, 'storeNotice'])->middleware('throttle:10,1')->name('notices.store');
    });

    // SMS to guardians and staff (the web composer's rules: send-sms = admins, class teachers for their own sections).
    // Estimate and send share the web's per-person counter ("sms-broadcast").
    Route::middleware('module:messaging')->group(function () {
        Route::get('portal/sms/options', [PortalSmsController::class, 'options'])->name('portal.sms.options');
        Route::get('portal/sms/history', [PortalSmsController::class, 'history'])->name('portal.sms.history');
        Route::post('portal/sms/estimate', [PortalSmsController::class, 'estimate'])->middleware('throttle:20,1,sms-broadcast')->name('portal.sms.estimate');
        Route::post('portal/sms', [PortalSmsController::class, 'send'])->middleware('throttle:20,1,sms-broadcast')->name('portal.sms.send');
    });

    // Parent ↔ teacher messages (the "chat" module)
    Route::middleware('module:chat')->group(function () {
        Route::get('portal/messages', [PortalMessageController::class, 'index'])->name('portal.messages.index');
        Route::post('portal/messages', [PortalMessageController::class, 'store'])->middleware('throttle:20,1')->name('portal.messages.store');
        Route::get('portal/messages/contacts', [PortalMessageController::class, 'contacts'])->name('portal.messages.contacts');
        Route::get('portal/messages/{conversation}', [PortalMessageController::class, 'show'])->name('portal.messages.show');
        Route::post('portal/messages/{conversation}', [PortalMessageController::class, 'reply'])->middleware('throttle:30,1')->name('portal.messages.reply');
    });
    // Class notices from teachers: a push announcement (checks the push module itself), not a conversation.
    Route::get('portal/broadcast', [PortalMessageController::class, 'broadcastSections'])->name('portal.broadcast.sections');
    Route::post('portal/broadcast', [PortalMessageController::class, 'broadcast'])->middleware('throttle:10,1')->name('portal.broadcast');

    // Parent–teacher meetings: teachers (own sections) and admins open them; parents book one slot per child
    Route::middleware('module:meetings')->group(function () {
        Route::get('portal/meetings', [PortalMeetingController::class, 'index'])->name('portal.meetings.index');
        Route::get('portal/meetings/options', [PortalMeetingController::class, 'options'])->name('portal.meetings.options');
        Route::post('portal/meetings', [PortalMeetingController::class, 'store'])->middleware('throttle:20,1')->name('portal.meetings.store');
        Route::get('portal/meetings/{meeting}', [PortalMeetingController::class, 'show'])->whereNumber('meeting')->name('portal.meetings.show');
        Route::post('portal/meetings/{meeting}/book', [PortalMeetingController::class, 'book'])->whereNumber('meeting')->middleware('throttle:30,1')->name('portal.meetings.book');
        Route::post('portal/meetings/bookings/{booking}/cancel', [PortalMeetingController::class, 'cancel'])->whereNumber('booking')->middleware('throttle:30,1')->name('portal.meetings.cancel');
    });

    // Permission slips: admins publish, parents answer Allow / Decline per child until the due date
    Route::middleware('module:permission_slips')->group(function () {
        Route::get('portal/slips', [PortalSlipController::class, 'index'])->name('portal.slips.index');
        Route::get('portal/slips/options', [PortalSlipController::class, 'options'])->name('portal.slips.options');
        Route::post('portal/slips', [PortalSlipController::class, 'store'])->middleware('throttle:10,1')->name('portal.slips.store');
        Route::get('portal/slips/{slip}', [PortalSlipController::class, 'show'])->whereNumber('slip')->name('portal.slips.show');
        Route::post('portal/slips/{slip}/respond', [PortalSlipController::class, 'respond'])->whereNumber('slip')->middleware('throttle:30,1')->name('portal.slips.respond');
    });

    // Event replies (Going / Maybe / Not going): parents reply, admins see the counts
    Route::middleware('module:events')->group(function () {
        Route::get('portal/events', [PortalEventController::class, 'index'])->name('portal.events.index');
        Route::get('portal/events/{slug}', [PortalEventController::class, 'show'])->name('portal.events.show');
        Route::put('portal/events/{slug}/reply', [PortalEventController::class, 'reply'])->middleware('throttle:30,1')->name('portal.events.reply');
    });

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

        // Photos of finished homework: students/parents send them, the class's teachers mark them seen.
        Route::get('portal/homework/{homework}/submission', [PortalHomeworkSubmissionController::class, 'show'])->name('portal.homework.submission');
        Route::post('portal/homework/{homework}/submission', [PortalHomeworkSubmissionController::class, 'store'])->middleware('throttle:20,1')->name('portal.homework.submit');
        Route::get('portal/homework/{homework}/submissions', [PortalHomeworkSubmissionController::class, 'index'])->name('portal.homework.submissions');
        Route::post('portal/homework-submissions/{submission}/seen', [PortalHomeworkSubmissionController::class, 'seen'])->middleware('throttle:60,1')->name('portal.homework.seen');
    });

    // Staff self check-in (server time, no location) and the office's view of the day.
    Route::get('portal/check-in', [PortalStaffAttendanceController::class, 'show'])->name('portal.check-in.show');
    Route::post('portal/check-in', [PortalStaffAttendanceController::class, 'checkIn'])->middleware('throttle:10,1')->name('portal.check-in');
    Route::post('portal/check-out', [PortalStaffAttendanceController::class, 'checkOut'])->middleware('throttle:10,1')->name('portal.check-out');
    Route::get('portal/admin/staff-attendance', [PortalStaffAttendanceController::class, 'day'])->name('portal.admin.staff-attendance');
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
