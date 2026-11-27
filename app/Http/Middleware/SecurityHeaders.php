<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Set before any view renders: @vite tags and the few inline scripts read it through Vite::cspNonce().
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($nonce));

        if ($request->isSecure()) {
            // includeSubDomains only on our own domain. On a school's custom domain it would force HTTPS
            // on every other subdomain the school runs (old results portals, mail) and could break them.
            $central = config('tenancy.central_domain');
            $ours = $request->getHost() === $central || str_ends_with($request->getHost(), '.'.$central);
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000'.($ours ? '; includeSubDomains' : ''));
        }

        return $response;
    }

    /**
     * Scripts run only from our own origin or with this request's nonce, so injected <script> tags and
     * inline event handlers (onclick=…) are refused. 'unsafe-eval' stays because Alpine's standard build
     * evaluates its x-* expressions; values reach those attributes only through @js(). Also: no <base>
     * hijacking, no plugins, no framing by other sites. Styles, images and media are not restricted.
     */
    private function contentSecurityPolicy(string $nonce): string
    {
        $scripts = ["'self'", "'nonce-{$nonce}'", "'unsafe-eval'"];

        // `npm run dev`: the browser loads modules from the Vite dev server, whose origin is in the hot file
        // (e.g. "http://[::1]:5173"). Never present in production, where assets come from public/build.
        if (Vite::isRunningHot()) {
            $devServer = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');
            if ($devServer !== '') {
                $scripts[] = $devServer;
            }
        }

        return "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; script-src ".implode(' ', $scripts);
    }
}
