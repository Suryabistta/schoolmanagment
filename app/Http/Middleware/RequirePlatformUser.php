<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Console routes: only platform staff (users without a school). */
class RequirePlatformUser
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isPlatformUser(), 403);

        return $next($request);
    }
}
