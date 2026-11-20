<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Tenancy\CurrentSchool;
use App\Tenancy\HostResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * First middleware on every web request: decides which school (if any) this host belongs to.
 * - Console host → no school; only console routes will accept the request.
 * - School subdomain / verified custom domain → that school.
 * - Subdomain of a school that has a verified primary custom domain → 301 to the custom domain.
 * - Suspended school → 503 page. Unknown host → 404.
 */
class IdentifyTenant
{
    public function __construct(private HostResolver $resolver, private CurrentSchool $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->current->set(null);
        $resolved = $this->resolver->resolve($request->getHost());

        if ($resolved === HostResolver::CONSOLE) {
            $request->attributes->set('platform_console', true);

            return $next($request);
        }

        if (! $resolved instanceof School) {
            abort(404);
        }

        $isApi = $request->is('api/*');

        if (! $resolved->isAccessible()) {
            if ($isApi) {
                return response()->json(['message' => 'This school is temporarily unavailable.'], 503);
            }

            return response()->view('errors.school-unavailable', ['school' => $resolved], 503);
        }

        $canonical = $resolved->canonicalHost();
        // The API answers on every host of the school: apps should not have to follow redirects.
        if (! $isApi && $request->isMethod('GET') && $canonical !== $request->getHost() && $resolved->primaryDomain) {
            return redirect()->to($request->getScheme().'://'.$canonical.$request->getRequestUri(), 301);
        }

        $this->current->set($resolved);

        return $next($request);
    }
}
