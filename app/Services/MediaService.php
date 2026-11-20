<?php

namespace App\Services;

use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Stores uploads on the public disk under unique names.
 *
 * Images are decoded and re-encoded with GD, which strips metadata and any
 * payload hidden in the original file. They are saved as WebP when the server
 * supports it, otherwise as JPEG (or PNG, to keep transparency).
 */
class MediaService
{
    public const DISK = 'public';

    public function __construct(private ?ImageManager $manager = null)
    {
        $this->manager ??= new ImageManager(new Driver);
    }

    /**
     * @return string Path relative to the public disk, e.g. "logos/9f1c….webp"
     */
    public function storeImage(UploadedFile $file, string $folder, int $maxWidth = 1920, int $quality = 82): string
    {
        $image = $this->manager->read($file->getRealPath());

        if ($image->width() > $maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }

        [$extension, $encoded] = match (true) {
            self::supportsWebp() => ['webp', $image->toWebp($quality)],
            $file->getMimeType() === 'image/png' => ['png', $image->toPng()],
            default => ['jpg', $image->toJpeg($quality)],
        };

        $path = $this->schoolFolder($folder).'/'.Str::uuid().'.'.$extension;
        Storage::disk(self::DISK)->put($path, (string) $encoded);

        return $path;
    }

    /**
     * Stores an image plus a square-ish thumbnail (for gallery grids).
     *
     * @return array{0: string, 1: string} [path, thumbPath]
     */
    public function storeImageWithThumb(UploadedFile $file, string $folder, int $thumbWidth = 600): array
    {
        $path = $this->storeImage($file, $folder);
        $thumb = $this->storeImage($file, $folder.'/thumbs', $thumbWidth, 78);

        return [$path, $thumb];
    }

    /**
     * Stores a non-image file (e.g. a PDF) under a random name.
     */
    public function storeFile(UploadedFile $file, string $folder): string
    {
        return $file->storeAs(
            $this->schoolFolder($folder),
            Str::uuid().'.'.$file->guessExtension(),
            self::DISK,
        );
    }

    /** Every school's files live under schools/{id}/ so they can be quota-counted, exported and isolated. */
    private function schoolFolder(string $folder): string
    {
        return 'schools/'.app(CurrentSchool::class)->getOrFail()->id.'/'.trim($folder, '/');
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    public static function supportsWebp(): bool
    {
        return function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);
    }
}
