<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Console routes: platform staff set up two-factor sign-in before they can open any console page. */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->hasTwoFactorEnabled()) {
            return redirect()->route(auth_area().'.two-factor.show')
                ->with('warning', 'Set up two-factor sign-in to use the console. It protects every school on the platform.');
        }

        return $next($request);
    }
}
