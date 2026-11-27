<?php

namespace App\Services;

use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stores uploads under unique names: website media on the public disk, and children's
 * photos, parent-teacher chat photos and homework files on the private disk (PRIVATE_DISK),
 * which is only reachable through authorised admin routes or short-lived signed links.
 *
 * Images are decoded and re-encoded with GD, which strips metadata and any
 * payload hidden in the original file. They are saved as WebP when the server
 * supports it, otherwise as JPEG (or PNG, to keep transparency).
 */
class MediaService
{
    public const DISK = 'public';

    /** storage/app/private: never served directly (config/filesystems.php "serve" => false). */
    public const PRIVATE_DISK = 'local';

    /** Types a private file may be shown as inline; anything else is sent as a download. */
    private const INLINE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

    public function __construct(private ?ImageManager $manager = null)
    {
        $this->manager ??= new ImageManager(new Driver);
    }

    /**
     * @return string Path relative to the disk, e.g. "schools/1/logos/9f1c….webp"
     */
    public function storeImage(UploadedFile $file, string $folder, int $maxWidth = 1920, int $quality = 82, string $disk = self::DISK): string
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
        Storage::disk($disk)->put($path, (string) $encoded);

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
    public function storeFile(UploadedFile $file, string $folder, string $disk = self::DISK): string
    {
        return $file->storeAs(
            $this->schoolFolder($folder),
            Str::uuid().'.'.$file->guessExtension(),
            $disk,
        );
    }

    /** Every school's files live under schools/{id}/ so they can be quota-counted, exported and isolated. */
    private function schoolFolder(string $folder): string
    {
        return 'schools/'.app(CurrentSchool::class)->getOrFail()->id.'/'.trim($folder, '/');
    }

    public function delete(?string $path, string $disk = self::DISK): void
    {
        if ($path) {
            Storage::disk($disk)->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    /**
     * A signed link to a private file for viewers without a session (mobile app, ID-card check page).
     * Bound to this host and valid for 30 to 60 minutes; it stays the same within each half hour
     * so the app's image cache still works.
     */
    public static function signedRoute(string $name, array $parameters): string
    {
        $now = now();
        $expires = $now->copy()->setTime($now->hour, $now->minute < 30 ? 0 : 30)->addHour();

        return URL::temporarySignedRoute($name, $expires, $parameters);
    }

    /** Sends a private file to a viewer the caller has already authorised. */
    public static function privateResponse(?string $path): StreamedResponse
    {
        $disk = Storage::disk(self::PRIVATE_DISK);
        abort_unless($path && $disk->exists($path), 404);
        $type = $disk->mimeType($path) ?: 'application/octet-stream';

        return $disk->response($path, basename($path), [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ], in_array($type, self::INLINE_TYPES, true) ? 'inline' : 'attachment');
    }

    /** A private image as a data: URI, for PDFs (mPDF reads the file itself, it cannot sign in). */
    public static function dataUri(?string $path): ?string
    {
        $disk = Storage::disk(self::PRIVATE_DISK);
        if (! $path || ! $disk->exists($path)) {
            return null;
        }

        return 'data:'.($disk->mimeType($path) ?: 'image/jpeg').';base64,'.base64_encode((string) $disk->get($path));
    }

    public static function supportsWebp(): bool
    {
        return function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false);
    }
}
