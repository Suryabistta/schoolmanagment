<?php

namespace App\Http\Middleware;

use App\Services\SignedLinks;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel's "signed" middleware (403 when the link is unsigned, edited or expired), except that a link
 * signed on any of the school's own hosts is accepted on the others, so it survives the redirect to
 * the school's primary domain. See SignedLinks.
 */
class ValidateSchoolSignature
{
    public function __construct(private SignedLinks $links) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->links->hasValidSignature($request)) {
            throw new InvalidSignatureException;
        }

        return $next($request);
    }
}
