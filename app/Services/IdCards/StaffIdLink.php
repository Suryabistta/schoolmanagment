<?php

namespace App\Services\IdCards;

use App\Models\StaffMember;
use Illuminate\Support\Facades\URL;

/**
 * The link inside a staff ID card's QR code. Signed, so it cannot be forged; validity follows
 * the staff member's status (active / on leave / left) at the moment it is scanned. Like
 * StudentIdLink, the signature covers the path only, so cards survive a change of domain.
 */
class StaffIdLink
{
    public function url(StaffMember $staff): string
    {
        return public_url(URL::signedRoute('verify.staff', ['staff' => $staff->id], absolute: false));
    }
}
