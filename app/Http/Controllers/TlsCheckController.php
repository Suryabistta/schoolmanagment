<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\SchoolDomain;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * "Ask" endpoint for on-demand TLS: 200 only for hosts we serve, so nobody can make
 * the server request certificates for arbitrary domains pointed at it.
 */
class TlsCheckController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $domain = strtolower((string) $request->query('domain'));
        $central = strtolower(config('tenancy.central_domain'));

        $allowed = match (true) {
            $domain === '' => false,
            $domain === config('tenancy.console_subdomain').'.'.$central => true,
            str_ends_with($domain, '.'.$central) => School::where('subdomain', substr($domain, 0, -strlen('.'.$central)))->exists(),
            default => SchoolDomain::where('domain', $domain)->whereNotNull('verified_at')->exists(),
        };

        return response('', $allowed ? 200 : 404);
    }
}
