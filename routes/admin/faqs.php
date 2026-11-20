<?php

use App\Http\Controllers\Admin\FaqController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:admissions')->group(function () {
    Route::patch('faqs/{faq}/move', [FaqController::class, 'move'])->name('faqs.move');
    Route::resource('faqs', FaqController::class)->except('show');
});
