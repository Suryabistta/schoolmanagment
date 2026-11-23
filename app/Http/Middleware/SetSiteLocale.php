<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the public website language: ?lang= (remembered in the session and a 1-year cookie),
 * then the visitor's earlier choice, then the school's "site_locale" setting.
 */
class SetSiteLocale
{
    public const LOCALES = ['en', 'ne'];

    public const COOKIE = 'site_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->query('lang');
        $explicit = is_string($requested) && in_array($requested, self::LOCALES, true);

        $previous = app()->getLocale();
        app()->setLocale(self::resolve($request));

        if ($explicit && $request->hasSession()) {
            $request->session()->put(self::COOKIE, $requested);
        }

        try {
            $response = $next($request);
        } finally {
            // Long-lived workers and tests reuse the app: don't leak the visitor's language into the next request.
            app()->setLocale($previous);
        }

        if ($explicit) {
            $response->headers->setCookie(Cookie::make(self::COOKIE, $requested, 60 * 24 * 365, httpOnly: true));
        }

        return $response;
    }

    /** The locale for this request, without side effects (also used by error pages rendered outside the route). */
    public static function resolve(Request $request): string
    {
        $candidates = [
            $request->query('lang'),
            $request->hasSession() ? $request->session()->get(self::COOKIE) : null,
            $request->cookie(self::COOKIE),
            current_school() ? setting('site_locale', 'en') : null,
        ];

        foreach ($candidates as $locale) {
            if (is_string($locale) && in_array($locale, self::LOCALES, true)) {
                return $locale;
            }
        }

        return 'en';
    }
}
