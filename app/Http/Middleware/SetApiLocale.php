<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The app sends Accept-Language: ne|en, so validation and other messages come back in the user's language. */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        $locale = $request->getPreferredLanguage(['en', 'ne']);
        if ($locale) {
            app()->setLocale($locale);
        }

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
