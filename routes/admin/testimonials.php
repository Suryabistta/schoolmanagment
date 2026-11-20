<?php

use App\Http\Controllers\Admin\TestimonialController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:testimonials')->group(function () {
    Route::patch('testimonials/{testimonial}/status', [TestimonialController::class, 'status'])->name('testimonials.status');
    Route::patch('testimonials/{testimonial}/move', [TestimonialController::class, 'move'])->name('testimonials.move');
    Route::resource('testimonials', TestimonialController::class)->except('show');
});
