<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use App\Services\Platform\SupportSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * School admin during platform support: read-only (only GET/HEAD, plus ending the session or signing
 * out), and signed out with an end entry in the audit log once SupportSession::MAX_MINUTES are up.
 */
class EnforceSupportSession
{
    public function __construct(private SupportSession $support, private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        // A support session opened before time limits existed has no start time: end it.
        if ($this->support->current($request) === null && $request->session()->has('support_by')) {
            $this->support->end($request, $this->audit, 'expired');

            return redirect()->route('admin.login')->with('status', 'The support session has ended.');
        }

        if ($this->support->current($request) === null) {
            return $next($request);
        }

        if ($this->support->secondsLeft($request) === 0) {
            $this->support->end($request, $this->audit, 'expired');

            return redirect()->route('admin.login')->with('status', 'The support session ended after '.SupportSession::MAX_MINUTES.' minutes.');
        }

        if (! in_array($request->method(), ['GET', 'HEAD'], true) && ! $request->routeIs('admin.support.end', 'admin.logout')) {
            $message = 'Support sessions are read-only: nothing was changed. Ask the school to make this change.';
            abort_if($request->expectsJson(), 403, $message);

            return back()->with('error', $message);
        }

        return $next($request);
    }
}
