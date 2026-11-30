<?php

namespace App\Rules;

use App\Services\MediaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * An uploaded image small enough, in pixels, for MediaService to decode with GD. A file's size
 * says nothing about its pixels: a few-KB PNG can declare 30000 × 30000 and need gigabytes once
 * decoded. Only the header is read (getimagesize), never the pixels.
 *
 * A file whose type is an image must also have a header that can be read, so a non-image
 * named .jpg is refused here too. Files of other types pass (e.g. a PDF homework attachment):
 * the "image"/"mimes" rules decide the type.
 */
class ImagePixelLimit implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || ! str_starts_with((string) $value->getMimeType(), 'image/')) {
            return;
        }

        $size = @getimagesize($value->getRealPath());

        if (! $size) {
            $fail(__('The :attribute could not be read as an image. Upload a JPG, PNG or WebP image.'));
        } elseif (! MediaService::fitsDecodeLimit($size[0], $size[1])) {
            $fail(__('The :attribute is too large to process. Use an image of at most :megapixels megapixels (for example :example × :example pixels), with no side longer than :side pixels.', [
                'megapixels' => MediaService::MAX_IMAGE_PIXELS / 1_000_000,
                'example' => (int) sqrt(MediaService::MAX_IMAGE_PIXELS),
                'side' => MediaService::MAX_IMAGE_SIDE,
            ]));
        }
    }
}
