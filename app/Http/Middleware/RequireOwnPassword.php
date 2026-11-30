<?php

namespace App\Http\Middleware;

use App\Services\Platform\SupportSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An account signed in with a temporary password (typed by an admin or the platform console) must pick
 * its own password before anything else. Signing out stays possible; a read-only platform support
 * session is not stopped, since it cannot change the password anyway.
 */
class RequireOwnPassword
{
    public function __construct(private SupportSession $support) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->must_change_password
            || $this->support->current($request) !== null
            || $request->routeIs('admin.password.change', 'admin.password.change.update', 'admin.logout', 'admin.support.end')) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, __('Choose your own password first.'));

        return redirect()->route('admin.password.change');
    }
}
