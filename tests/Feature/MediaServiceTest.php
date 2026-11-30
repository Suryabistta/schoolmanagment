<?php

use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

it('refuses to decode an image whose header declares more pixels than the limit', function (UploadedFile $file) {
    Storage::fake('public');

    expect(fn () => app(MediaService::class)->storeImage($file, 'gallery'))
        ->toThrow(ValidationException::class, 'This image is too large to process or could not be read.');

    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'over the pixel limit' => fn () => pngDeclaring(8000, 8000),
    'dimensions unreadable' => fn () => UploadedFile::fake()->createWithContent('photo.jpg', 'not an image'),
]);
