<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * The Android app (APK) offered on every school's website at /app, for phones that install it outside
 * Google Play. One file for the whole platform: the app finds each school itself. It lives on the public
 * disk under downloads/, which deploys never overwrite; upload a new build there to update the link.
 */
final class AppDownload
{
    public const PATH = 'downloads/school-app.apk';

    /** The name the phone saves the file under. */
    public const FILE_NAME = 'school-app.apk';

    public const MIME_TYPE = 'application/vnd.android.package-archive';

    public static function available(): bool
    {
        return Storage::disk('public')->exists(self::PATH);
    }

    public static function absolutePath(): string
    {
        return Storage::disk('public')->path(self::PATH);
    }

    /** "24 MB", for the download button. */
    public static function sizeLabel(): string
    {
        $megabytes = Storage::disk('public')->size(self::PATH) / 1024 / 1024;

        return max(1, (int) round($megabytes)).' MB';
    }
}
