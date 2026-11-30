<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\AppDownload;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** /app: the Android app for parents, students and staff, when the school uses the app and a build is uploaded. */
class AppDownloadController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        abort_unless(AppDownload::available(), 404);

        return response()->download(AppDownload::absolutePath(), AppDownload::FILE_NAME, [
            'Content-Type' => AppDownload::MIME_TYPE,
            'Cache-Control' => 'no-cache',
        ]);
    }
}
