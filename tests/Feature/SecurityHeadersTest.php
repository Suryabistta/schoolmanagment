<?php

use App\Models\SchoolDomain;
use App\Tenancy\HostResolver;

it('sends security headers on public pages', function () {
    $this->get('/')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
});

it('only includes subdomains in HSTS on the platform\'s own domain', function () {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'school.edu.np', 'verified_at' => now()]);
    HostResolver::forget('school.edu.np');

    $this->get('https://test.localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    $this->get('https://school.edu.np/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $this->get('http://test.localhost/')->assertHeaderMissing('Strict-Transport-Security');
});
