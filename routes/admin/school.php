<?php

use App\Http\Controllers\Admin\PrivateMediaController;
use App\Http\Controllers\Admin\School\AcademicYearController;
use App\Http\Controllers\Admin\School\CertificateController;
use App\Http\Controllers\Admin\School\GuardianAppPinController;
use App\Http\Controllers\Admin\School\PeopleImportController;
use App\Http\Controllers\Admin\School\PromotionController;
use App\Http\Controllers\Admin\School\SchoolClassController;
use App\Http\Controllers\Admin\School\SectionController;
use App\Http\Controllers\Admin\School\StaffController;
use App\Http\Controllers\Admin\School\StaffIdCardController;
use App\Http\Controllers\Admin\School\StudentAppPinController;
use App\Http\Controllers\Admin\School\StudentController;
use App\Http\Controllers\Admin\School\StudentIdCardController;
use App\Http\Controllers\Admin\School\StudentImportController;
use App\Http\Controllers\Admin\School\StudentSearchController;
use Illuminate\Support\Facades\Route;

/*
| School management foundation (docs/05-SCHOOL-MANAGEMENT.md).
| "students" module: academic years, classes, sections, students, enrollments, guardians.
| "staff" module: staff records.
*/

Route::middleware('module:students')->group(function () {
    Route::middleware('can:manage-school-structure')->group(function () {
        Route::post('academic-years/{academicYear}/current', [AcademicYearController::class, 'current'])->name('academic-years.current');
        Route::post('academic-years/{academicYear}/copy', [AcademicYearController::class, 'copy'])->name('academic-years.copy');
        Route::resource('academic-years', AcademicYearController::class)->except('show')->parameters(['academic-years' => 'academicYear']);

        Route::post('classes/defaults', [SchoolClassController::class, 'defaults'])->name('classes.defaults');
        Route::resource('classes', SchoolClassController::class)->except('show')->parameters(['classes' => 'schoolClass']);
        Route::get('classes/{schoolClass}/sections/create', [SectionController::class, 'create'])->name('sections.create');
        Route::post('classes/{schoolClass}/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::get('sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
        Route::put('sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    });

    Route::middleware('can:manage-students')->group(function () {
        Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
        Route::get('students/import', [StudentImportController::class, 'create'])->name('students.import');
        Route::get('guardians/import', [PeopleImportController::class, 'guardiansForm'])->name('guardians.import');
        Route::post('guardians/import', [PeopleImportController::class, 'guardiansStore'])->middleware('throttle:10,1')->name('guardians.import.store');
        Route::post('students/import', [StudentImportController::class, 'store'])->name('students.import.store');
        Route::get('students/promote', [PromotionController::class, 'create'])->name('students.promote');
        Route::post('students/promote', [PromotionController::class, 'store'])->name('students.promote.store');
        Route::put('students/{student}/enrollment', [StudentController::class, 'enroll'])->name('students.enroll');

        // Privacy Act requests: everything held about one student, and erasing a former student's personal data.
        // POST, so a read-only platform support session can do neither.
        Route::post('students/{student}/data-export', [StudentController::class, 'exportData'])->middleware('throttle:10,1')->name('students.data-export');
        Route::post('students/{student}/erase', [StudentController::class, 'erase'])->middleware('throttle:10,1')->name('students.erase');

        // Student's own app access (admission number + PIN)
        Route::post('students/{student}/app-pin', [StudentAppPinController::class, 'store'])->name('students.app-pin');
        Route::delete('students/{student}/app-pin', [StudentAppPinController::class, 'destroy'])->name('students.app-pin.destroy');

        // Parent mobile app access (phone + PIN)
        Route::post('students/{student}/guardians/{guardian}/app-pin', [GuardianAppPinController::class, 'store'])->name('guardians.app-pin');
        Route::delete('students/{student}/guardians/{guardian}/app-pin', [GuardianAppPinController::class, 'destroy'])->name('guardians.app-pin.destroy');

        // ID card printing (bulk and single)
        Route::get('students/id-cards', [StudentIdCardController::class, 'index'])->name('students.id-cards');
        Route::get('students/{student}/id-card', [StudentIdCardController::class, 'show'])->name('students.id-card');

        // Certificates (Character, Transfer, Bonafide)
        Route::get('students/{student}/certificates', [CertificateController::class, 'index'])->name('students.certificates.index');
        Route::get('students/{student}/certificates/create', [CertificateController::class, 'create'])->name('students.certificates.create');
        Route::post('students/{student}/certificates', [CertificateController::class, 'store'])->name('students.certificates.store');
        Route::get('certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
    });

    // Student picker typeahead (x-admin.student-picker). Permission depends on the asking form ("for"); see the controller.
    Route::get('students/search', StudentSearchController::class)->middleware('throttle:120,1')->name('students.search');

    // Index and show are open to teachers/accountants (scoped by StudentPolicy + Roster); the rest is admin-only via the policy.
    Route::get('students/{student}/photo', [PrivateMediaController::class, 'studentPhoto'])->name('students.photo');
    Route::resource('students', StudentController::class);
});

Route::middleware(['module:staff', 'can:manage-staff'])->group(function () {
    Route::get('staff/id-cards', [StaffIdCardController::class, 'index'])->name('staff.id-cards');
    Route::get('staff/import', [PeopleImportController::class, 'staffForm'])->name('staff.import');
    Route::post('staff/import', [PeopleImportController::class, 'staffStore'])->middleware('throttle:10,1')->name('staff.import.store');
    Route::get('staff/{staffMember}/id-card', [StaffIdCardController::class, 'show'])->name('staff.id-card');
    Route::resource('staff', StaffController::class)->except('show')->parameters(['staff' => 'staffMember']);
});
