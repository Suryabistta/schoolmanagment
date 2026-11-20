<?php

namespace App\Tenancy;

use App\Models\School;
use App\Models\SchoolDomain;
use Illuminate\Support\Facades\Cache;

/**
 * Maps a request host to the platform console, a school, or nothing.
 */
class HostResolver
{
    public const CONSOLE = 'console';

    /** @return School|self::CONSOLE|null */
    public function resolve(string $host): School|string|null
    {
        $host = strtolower(rtrim($host, '.'));
        $central = strtolower(config('tenancy.central_domain'));

        if ($host === config('tenancy.console_subdomain').'.'.$central) {
            return self::CONSOLE;
        }

        if (app()->environment('local') && in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true)) {
            $sub = request()->header('X-School-Subdomain') ?? request()->query('school') ?? 'hvs';
            $schoolId = School::where('subdomain', $sub)->value('id') ?? School::first()?->id;

            return $schoolId ? School::with(['plan', 'primaryDomain'])->find($schoolId) : null;
        }

        $schoolId = Cache::remember("tenancy:host:{$host}", config('tenancy.host_cache_seconds'), function () use ($host, $central) {
            if (str_ends_with($host, '.'.$central)) {
                $sub = substr($host, 0, -strlen('.'.$central));

                return str_contains($sub, '.') ? null : School::where('subdomain', $sub)->value('id');
            }

            return SchoolDomain::where('domain', $host)->whereNotNull('verified_at')->value('school_id');
        });

        return $schoolId ? School::with(['plan', 'primaryDomain'])->find($schoolId) : null;
    }

    public static function forget(string $host): void
    {
        Cache::forget('tenancy:host:'.strtolower($host));
    }
}
