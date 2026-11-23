<?php

namespace App\Services\IdCards;

use App\Models\Enrollment;
use Illuminate\Support\Facades\URL;

/**
 * The link inside a student ID card's QR code. Signed (cannot be forged or edited) and tied to
 * one year's enrollment, so it stops verifying when the student leaves or the year rolls over.
 * Permanent on purpose: printed cards and offline phones must keep working all year.
 */
class StudentIdLink
{
    public function url(Enrollment $enrollment): string
    {
        return URL::signedRoute('verify.student', ['enrollment' => $enrollment->id]);
    }
}
