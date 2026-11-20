<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolDomain;
use App\Services\AuditLogger;
use App\Services\DomainVerifier;
use App\Tenancy\HostResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolDomainController extends Controller
{
    public function store(Request $request, School $school, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['domain' => strtolower(trim(preg_replace('#^https?://|/.*$#i', '', (string) $request->input('domain'))))]);
        $central = config('tenancy.central_domain');

        $data = $request->validate([
            'domain' => [
                'required', 'string', 'max:253', 'unique:school_domains,domain',
                'regex:/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
                function ($attr, $value, $fail) use ($central) {
                    if ($value === $central || str_ends_with($value, '.'.$central)) {
                        $fail('Platform subdomains are assigned automatically; enter the school\'s own domain.');
                    }
                },
            ],
        ], ['domain.regex' => 'Enter a domain name such as school.edu.np or www.school.edu.np.']);

        $domain = $school->domains()->create(['domain' => $data['domain']]);
        $audit->log('school.domain_added', $school, ['domain' => $domain->domain]);

        return back()->with('success', 'Domain added. Point it at the platform, then press Check DNS.');
    }

    public function verify(Request $request, School $school, SchoolDomain $domain, DomainVerifier $verifier, AuditLogger $audit): RedirectResponse
    {
        // "Mark verified" lets the platform owner confirm manually (e.g. behind a proxy where DNS shows the proxy).
        $ok = $request->boolean('manual')
            ? (bool) $domain->forceFill(['verified_at' => now(), 'last_checked_at' => now()])->save()
            : $verifier->check($domain);

        HostResolver::forget($domain->domain);
        $audit->log($ok ? 'school.domain_verified' : 'school.domain_check_failed', $school, ['domain' => $domain->domain, 'manual' => $request->boolean('manual')]);

        return back()->with($ok ? 'success' : 'error', $ok
            ? "{$domain->domain} is verified."
            : "{$domain->domain} does not point at the platform yet. DNS changes can take a few hours.");
    }

    public function primary(School $school, SchoolDomain $domain, AuditLogger $audit): RedirectResponse
    {
        abort_unless($domain->isVerified(), 422, 'Only a verified domain can be primary.');

        DB::transaction(function () use ($school, $domain) {
            $school->domains()->update(['is_primary' => false]);
            $domain->update(['is_primary' => true]);
        });

        HostResolver::forget($school->subdomainHost());
        $audit->log('school.domain_primary', $school, ['domain' => $domain->domain]);

        return back()->with('success', "{$domain->domain} is now the main address. The subdomain redirects to it.");
    }

    public function destroy(School $school, SchoolDomain $domain, AuditLogger $audit): RedirectResponse
    {
        $domain->delete();
        HostResolver::forget($domain->domain);
        HostResolver::forget($school->subdomainHost());
        $audit->log('school.domain_removed', $school, ['domain' => $domain->domain]);

        return back()->with('success', "{$domain->domain} removed.");
    }
}
