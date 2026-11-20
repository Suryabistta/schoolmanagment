<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Site\AdmissionInquiryRequest as SiteRequest;

/** The website's rules, without the browser-only spam checks (honeypot, form timer). Rate limits still apply. */
class AdmissionInquiryRequest extends SiteRequest
{
    public function after(): array
    {
        return [];
    }

    public function isSpam(): bool
    {
        return false;
    }
}
