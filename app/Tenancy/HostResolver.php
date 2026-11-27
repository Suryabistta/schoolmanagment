<?php

namespace App\Tenancy;

use App\Models\School;
use App\Models\SchoolDomain;
use Illuminate\Support\Facades\Cache;

/**
 * Maps a request host to the platform console, a school, or nothing.
 *
 * Hosts that belong to a school are cached (tenancy.host_cache_seconds; cleared with forget()).
 * Unknown hosts are never cached: the Host header is chosen by the client, so caching misses
 * would let anyone add cache rows without limit. A new school or a newly verified domain
 * therefore works at once.
 */
class HostResolver
{
    public const CONSOLE = 'console';

    /** @return School|self::CONSOLE|null */
    public function resolve(string $host): School|string|null
    {
        $host = self::normalize($host);
        $central = strtolower(config('tenancy.central_domain'));

        if ($host === config('tenancy.console_subdomain').'.'.$central) {
            return self::CONSOLE;
        }

        if (app()->environment('local') && in_array($host, ['localhost', '127.0.0.1', '0.0.0.0'], true)) {
            $sub = request()->header('X-School-Subdomain') ?? request()->query('school') ?? 'hvs';
            $schoolId = School::where('subdomain', $sub)->value('id') ?? School::first()?->id;

            return $schoolId ? School::with(['plan', 'primaryDomain'])->find($schoolId) : null;
        }

        $schoolId = Cache::get(self::cacheKey($host));

        if ($schoolId === null) {
            $schoolId = $this->schoolIdFor($host, $central);

            if ($schoolId !== null) {
                Cache::put(self::cacheKey($host), $schoolId, config('tenancy.host_cache_seconds'));
            }
        }

        return $schoolId ? School::with(['plan', 'primaryDomain'])->find($schoolId) : null;
    }

    public static function forget(string $host): void
    {
        Cache::forget(self::cacheKey(self::normalize($host)));
    }

    /** A school subdomain of the central domain, or a verified custom domain. */
    private function schoolIdFor(string $host, string $central): ?int
    {
        if (str_ends_with($host, '.'.$central)) {
            $sub = substr($host, 0, -strlen('.'.$central));
            $schoolId = str_contains($sub, '.') ? null : School::where('subdomain', $sub)->value('id');
        } else {
            $schoolId = SchoolDomain::where('domain', $host)->whereNotNull('verified_at')->value('school_id');
        }

        return $schoolId === null ? null : (int) $schoolId;
    }

    private static function normalize(string $host): string
    {
        return strtolower(rtrim($host, '.'));
    }

    private static function cacheKey(string $host): string
    {
        return "tenancy:host:{$host}";
    }
}
