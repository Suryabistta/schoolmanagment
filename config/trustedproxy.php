<?php

/*
| Proxies in front of this server (Cloudflare, a load balancer) whose X-Forwarded-For and
| X-Forwarded-Proto headers are believed, so rate limits and the audit log see the visitor's IP
| and HTTPS is detected when the proxy terminates TLS.
|
| TRUSTED_PROXIES: comma-separated IP addresses or CIDR ranges of those proxies, e.g. Cloudflare's
| published ranges. "*" trusts whatever address connects: only for a proxy that replaces (not
| appends to) X-Forwarded-For, behind a firewall that lets nothing else reach this server,
| otherwise visitors can pick their own IP. Empty (the default): no proxy is trusted.
|
| Read on every request by Illuminate\Http\Middleware\TrustProxies; the headers it may use are
| set in bootstrap/app.php (never X-Forwarded-Host: the host decides which school is served).
*/

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [
    'proxies' => match ($proxies) {
        '' => null,
        '*', '**' => '*',
        default => array_values(array_filter(array_map(trim(...), explode(',', $proxies)))),
    },
];
