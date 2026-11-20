<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Restricts what a page can be turned into without touching scripts (Alpine needs inline evaluation):
        // no <base> hijacking, no plugins, no framing by other sites.
        $response->headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'");

        if ($request->isSecure()) {
            // includeSubDomains only on our own domain. On a school's custom domain it would force HTTPS
            // on every other subdomain the school runs (old results portals, mail) and could break them.
            $central = config('tenancy.central_domain');
            $ours = $request->getHost() === $central || str_ends_with($request->getHost(), '.'.$central);
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000'.($ours ? '; includeSubDomains' : ''));
        }

        return $response;
    }
}
