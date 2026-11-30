<?php

use App\Http\Controllers\Site\AboutController;
use App\Http\Controllers\Site\AcademicController;
use App\Http\Controllers\Site\AchievementController;
use App\Http\Controllers\Site\AdmissionController;
use App\Http\Controllers\Site\AdmissionInquiryController;
use App\Http\Controllers\Site\AppDownloadController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\DocumentController;
use App\Http\Controllers\Site\EventController;
use App\Http\Controllers\Site\FacilityController;
use App\Http\Controllers\Site\GalleryController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\NewsController;
use App\Http\Controllers\Site\NoticeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PrivateMediaController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\TeamController;
use App\Http\Controllers\Site\VerifyIdController;
use App\Http\Middleware\ValidateSchoolSignature;
use Illuminate\Support\Facades\Route;

/*
| Public school website. Loaded with the "web" + "tenant" middleware (bootstrap/app.php).
| Each optional section sits behind its module switch.
*/

Route::get('/', HomeController::class)->name('home');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('about', [AboutController::class, 'index'])->name('about');
Route::get('about/{page:slug}', [AboutController::class, 'show'])->name('about.show');

Route::get('academics', [AcademicController::class, 'index'])->name('academics.index')->middleware('module:academics');
Route::get('academics/programs/{program:slug}', [AcademicController::class, 'program'])->name('academics.program')->middleware('module:academics');
Route::get('academics/{page:slug}', [AcademicController::class, 'page'])->name('academics.page')->middleware('module:academics');

Route::middleware('module:admissions')->group(function () {
    Route::get('admissions', AdmissionController::class)->name('admissions');
    Route::post('admissions/inquiry', [AdmissionInquiryController::class, 'store'])->middleware('throttle:public-forms')->name('admissions.inquiry');
    Route::get('admissions/thank-you', [AdmissionInquiryController::class, 'thanks'])->name('admissions.thanks');
});
Route::get('our-team', TeamController::class)->name('team')->middleware('module:team');

Route::get('facilities', [FacilityController::class, 'index'])->name('facilities.index')->middleware('module:facilities');
Route::get('facilities/{facility:slug}', [FacilityController::class, 'show'])->name('facilities.show')->middleware('module:facilities');

Route::get('news', [NewsController::class, 'index'])->name('news.index')->middleware('module:news');
Route::get('news/{article:slug}', [NewsController::class, 'show'])->name('news.show')->middleware('module:news');

Route::get('notices', [NoticeController::class, 'index'])->name('notices.index')->middleware('module:notices');
Route::get('notices/{notice:slug}', [NoticeController::class, 'show'])->name('notices.show')->middleware('module:notices');
Route::get('notices/{notice:slug}/download', [NoticeController::class, 'download'])->name('notices.download')->middleware('module:notices');

Route::get('events', [EventController::class, 'index'])->name('events.index')->middleware('module:events');
Route::get('events/{event:slug}', [EventController::class, 'show'])->name('events.show')->middleware('module:events');

Route::get('gallery', [GalleryController::class, 'index'])->name('gallery.index')->middleware('module:gallery');
Route::get('gallery/{album:slug}', [GalleryController::class, 'show'])->name('gallery.show')->middleware('module:gallery');

Route::get('achievements', AchievementController::class)->name('achievements')->middleware('module:achievements');
Route::get('app', AppDownloadController::class)->name('app.download')->middleware('module:portal');
Route::get('contact', [ContactController::class, 'show'])->name('contact');
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:public-forms')->name('contact.store');
Route::get('contact/thank-you', [ContactController::class, 'thanks'])->name('contact.thanks');

// Public "pay your fee" pages (fees module).
require __DIR__.'/fees-public.php';

Route::get('page/{page:slug}', PageController::class)->name('page.show');

// ID card QR: any phone camera can check a card. No route-model binding: the controller checks the
// signature (path only, so cards survive a change of domain) before it looks anything up.
Route::get('verify/student/{enrollment}', [VerifyIdController::class, 'student'])->middleware('throttle:60,1')->name('verify.student');
Route::get('verify/staff/{staff}', [VerifyIdController::class, 'staff'])->middleware('throttle:60,1')->name('verify.staff');

// PDF documents from the mobile app: short-lived signed links (see PortalChildController). ValidateSchoolSignature:
// a link the app made on the subdomain still opens after the redirect to the school's primary domain.
Route::middleware([ValidateSchoolSignature::class, 'throttle:30,1'])->prefix('documents')->name('documents.')->group(function () {
    Route::get('receipt/{payment}', [DocumentController::class, 'receipt'])->middleware('module:fees')->name('receipt');
    Route::get('report-card/{enrollment}/{term}', [DocumentController::class, 'reportCard'])->middleware('module:exams')->name('report-card');
    Route::get('payslip/{payroll}', [DocumentController::class, 'payslip'])->middleware('module:payroll')->name('payslip');
    Route::get('admit-card/{enrollment}/{term}', [DocumentController::class, 'admitCard'])->middleware('module:exams')->name('admit-card');
});

// Children's photos, chat photos and homework files for the app and the ID-card check page: short-lived
// signed links (MediaService::signedRoute), valid on every host of the school. The admin panel uses its own signed-in routes instead.
Route::middleware([ValidateSchoolSignature::class, 'throttle:120,1'])->prefix('media')->name('media.')->group(function () {
    Route::get('student-photo/{student}', [PrivateMediaController::class, 'studentPhoto'])->middleware('module:students')->name('student-photo');
    Route::get('message-photo/{message}', [PrivateMediaController::class, 'messagePhoto'])->middleware('module:chat')->name('message-photo');
    Route::get('homework/{homework}', [PrivateMediaController::class, 'homeworkAttachment'])->middleware('module:homework')->name('homework');
    Route::get('homework-submission/{submission}/{photo}', [PrivateMediaController::class, 'homeworkSubmissionPhoto'])
        ->whereNumber('photo')->middleware(['module:homework', 'module:portal'])->name('homework-submission');
});
