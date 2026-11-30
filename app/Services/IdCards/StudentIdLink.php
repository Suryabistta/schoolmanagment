<?php

namespace App\Services\IdCards;

use App\Models\Enrollment;
use Illuminate\Support\Facades\URL;

/**
 * The link inside a student ID card's QR code. Signed (cannot be forged or edited) and tied to
 * one year's enrollment, so it stops verifying when the student leaves or the year rolls over.
 * Permanent on purpose: printed cards and offline phones must keep working all year.
 * The signature covers the path only, not the host, so a printed card keeps verifying when the
 * school moves to (or between) custom domains; the link points at the school's primary domain.
 */
class StudentIdLink
{
    public function url(Enrollment $enrollment): string
    {
        return public_url(URL::signedRoute('verify.student', ['enrollment' => $enrollment->id], absolute: false));
    }
}
