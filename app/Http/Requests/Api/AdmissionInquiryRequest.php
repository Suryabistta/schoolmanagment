<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Site\AdmissionInquiryRequest as SiteRequest;

/**
 * The website's rules and honeypot (isSpam()), without the form timer: the app cannot
 * send the signed "form shown at" token. Rate limits still apply.
 */
class AdmissionInquiryRequest extends SiteRequest
{
    public function after(): array
    {
        return [];
    }
}
