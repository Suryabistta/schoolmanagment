<?php

return [
    /*
    | The platform's own domain. Schools live at {subdomain}.{central_domain};
    | the platform console lives at {console_subdomain}.{central_domain}.
    | Locally "localhost" works without hosts-file edits: hvs.localhost:8000.
    */
    'central_domain' => env('CENTRAL_DOMAIN', 'localhost'),

    'console_subdomain' => env('CONSOLE_SUBDOMAIN', 'admin'),

    // Subdomains a school may never claim.
    'reserved_subdomains' => ['admin', 'api', 'app', 'www', 'mail', 'smtp', 'ftp', 'cdn', 'static', 'assets', 'support', 'help', 'status', 'billing', 'portal', 'docs', 'blog'],

    // Custom domains must point here: CNAME for www/sub-domains, A record for apex domains.
    'cname_target' => env('TENANCY_CNAME_TARGET', 'schools.'.env('CENTRAL_DOMAIN', 'localhost')),
    'server_ip' => env('TENANCY_SERVER_IP'),

    'host_cache_seconds' => 600,
];
