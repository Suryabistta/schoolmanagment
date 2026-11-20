<?php

use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\GalleryItemController;
use Illuminate\Support\Facades\Route;

Route::middleware('module:gallery')->group(function () {
    Route::patch('gallery/{album}/status', [GalleryController::class, 'status'])->name('gallery.status');
    Route::patch('gallery/{album}/move', [GalleryController::class, 'move'])->name('gallery.move');
    Route::resource('gallery', GalleryController::class)->except('show')->parameters(['gallery' => 'album']);

    Route::scopeBindings()->prefix('gallery/{album}/items')->name('gallery.items.')->group(function () {
        Route::post('photos', [GalleryItemController::class, 'storePhotos'])->name('photos');
        Route::post('video', [GalleryItemController::class, 'storeVideo'])->name('video');
        Route::put('{item}', [GalleryItemController::class, 'update'])->name('update');
        Route::patch('{item}/move', [GalleryItemController::class, 'move'])->name('move');
        Route::patch('{item}/cover', [GalleryItemController::class, 'cover'])->name('cover');
        Route::delete('{item}', [GalleryItemController::class, 'destroy'])->name('destroy');
    });
});
