<?php

namespace App\Services;

use App\Models\SchoolDomain;

/**
 * Checks that a custom domain points at the platform: a CNAME to the configured
 * target, or an A record to the server IP (for apex domains such as school.edu.np).
 */
class DomainVerifier
{
    public function check(SchoolDomain $domain): bool
    {
        $target = strtolower(rtrim((string) config('tenancy.cname_target'), '.'));
        $ip = config('tenancy.server_ip');

        $cnames = array_map(fn ($r) => strtolower(rtrim($r['target'] ?? '', '.')), $this->lookup($domain->domain, DNS_CNAME));
        $aRecords = array_column($this->lookup($domain->domain, DNS_A), 'ip');

        $ok = in_array($target, $cnames, true) || ($ip && in_array($ip, $aRecords, true));

        $domain->forceFill(['last_checked_at' => now(), 'verified_at' => $ok ? ($domain->verified_at ?? now()) : null])->save();

        return $ok;
    }

    /** @return list<array<string, mixed>> */
    protected function lookup(string $host, int $type): array
    {
        return @dns_get_record($host, $type) ?: [];
    }
}
