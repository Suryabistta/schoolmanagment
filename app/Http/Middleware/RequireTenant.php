<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** School routes: 404 unless the request was resolved to a school. */
class RequireTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app(CurrentSchool::class)->check(), 404);

        return $next($request);
    }
}
