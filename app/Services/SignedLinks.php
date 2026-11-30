<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Checks signed links so they keep working on every host of the school. A school answers on its
 * subdomain and its verified custom domains, and the subdomain redirects to the primary domain
 * (path and query string kept). That redirect changes the host an absolute signature covers, so an
 * ID card printed before the school moved to its own domain, or a photo link the app made on the
 * subdomain, would otherwise fail.
 *
 * A link is accepted when it has not expired and its signature matches either the relative path
 * (links made with absolute: false, such as ID cards) or the full URL on one of the current school's
 * own hosts. A link signed on another school's host never matches; a relative link only names
 * records, which the tenant scope then looks up within this school.
 */
class SignedLinks
{
    /** Query parameters a link may gain after signing: the site's language switch adds ?lang=. */
    private const UNSIGNED_QUERY = ['lang'];

    public function hasValidSignature(Request $request): bool
    {
        if (! URL::signatureHasNotExpired($request)) {
            return false;
        }

        if (URL::hasCorrectSignature($request, false, self::UNSIGNED_QUERY) || URL::hasCorrectSignature($request, true, self::UNSIGNED_QUERY)) {
            return true;
        }

        foreach ($this->schoolRoots($request) as $root) {
            if (URL::hasCorrectSignature($this->onRoot($request, $root), true, self::UNSIGNED_QUERY)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> "scheme://host" of every host this school answers on, other than the request's own */
    private function schoolRoots(Request $request): array
    {
        $school = current_school();
        if (! $school) {
            return [];
        }

        $hosts = [$school->subdomainHost(), ...$school->domains()->whereNotNull('verified_at')->pluck('domain')->all()];
        $roots = [];
        foreach ($hosts as $host) {
            array_push($roots, 'https://'.$host, 'http://'.$host);
        }

        return array_values(array_diff(array_unique($roots), [$request->getSchemeAndHttpHost()]));
    }

    /** The same request as if it had arrived on $root: path and raw query string unchanged. */
    private function onRoot(Request $request, string $root): Request
    {
        $candidate = Request::create($root.$request->getRequestUri());
        $candidate->server->set('QUERY_STRING', (string) $request->server->get('QUERY_STRING'));

        return $candidate;
    }
}
