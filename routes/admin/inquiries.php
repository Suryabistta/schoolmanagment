<?php

use App\Http\Controllers\Admin\InquiryController;
use Illuminate\Support\Facades\Route;

$inquiryRoutes = function (string $prefix, string $type) {
    Route::get($prefix, [InquiryController::class, 'index'])->name("{$prefix}.index")->defaults('type', $type);
    Route::get("{$prefix}/export", [InquiryController::class, 'export'])->name("{$prefix}.export")->defaults('type', $type);
    Route::get("{$prefix}/{reference}", [InquiryController::class, 'show'])->name("{$prefix}.show")->defaults('type', $type);
    Route::put("{$prefix}/{reference}", [InquiryController::class, 'update'])->name("{$prefix}.update")->defaults('type', $type);
    Route::post("{$prefix}/{reference}/resend", [InquiryController::class, 'resend'])->name("{$prefix}.resend")->defaults('type', $type);
    Route::delete("{$prefix}/{reference}", [InquiryController::class, 'destroy'])->name("{$prefix}.destroy")->defaults('type', $type);
};

Route::middleware('module:admissions')->group(fn () => $inquiryRoutes('admission-inquiries', 'admission'));
$inquiryRoutes('contact-inquiries', 'contact');
