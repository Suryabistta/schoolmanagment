<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin panel and console speak the signed-in person's own language (My account → Language),
 * English by default. The public website keeps its own choice (SetSiteLocale).
 */
class SetUserLocale
{
    public const LOCALES = ['en', 'ne'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        $previous = app()->getLocale();
        app()->setLocale($user->preferredLocale());

        try {
            return $next($request);
        } finally {
            // Long-lived workers and tests reuse the app: don't leak one person's language into the next request.
            app()->setLocale($previous);
        }
    }
}
