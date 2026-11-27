<?php

use App\Rules\ImagePixelLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

function passesPixelLimit(UploadedFile $file): bool
{
    return Validator::make(['photo' => $file], ['photo' => [new ImagePixelLimit]])->passes();
}

it('accepts images up to 16 megapixels and 8000 pixels a side', function (int $width, int $height) {
    expect(passesPixelLimit(pngDeclaring($width, $height)))->toBeTrue();
})->with([
    'square at the limit' => [4000, 4000],
    '16 MP phone photo' => [4608, 3456],
    '13 MP phone photo' => [4160, 3120],
    'panorama at the side limit' => [8000, 2000],
]);

it('rejects images with more pixels than GD may decode, however small the file', function (int $width, int $height) {
    $validator = Validator::make(['photo' => pngDeclaring($width, $height)], ['photo' => [new ImagePixelLimit]]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('photo'))->toBe('The photo is too large to process. Use an image of at most 16 megapixels (for example 4000 × 4000 pixels), with no side longer than 8000 pixels.');
})->with([
    '24 MP phone photo' => [5712, 4284],
    'side over the limit' => [8001, 1000],
    'old 8000 × 8000 cap' => [8000, 8000],
    'decompression bomb' => [30000, 30000],
]);

it('rejects an image whose header cannot be read', function () {
    $validator = Validator::make(['photo' => UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1; ?>')], ['photo' => [new ImagePixelLimit]]);

    expect($validator->errors()->first('photo'))->toBe('The photo could not be read as an image. Upload a JPG, PNG or WebP image.');
});

it('leaves files that are not images to the other rules', function () {
    expect(passesPixelLimit(UploadedFile::fake()->createWithContent('worksheet.pdf', "%PDF-1.4\n%%EOF")))->toBeTrue();
});
