<?php

use App\Models\SchoolDomain;
use App\Tenancy\HostResolver;

/** The nonce in a response's script-src, or null. */
function cspNonce(string $policy): ?string
{
    return preg_match("/'nonce-([^']+)'/", $policy, $m) ? $m[1] : null;
}

it('sends security headers on public pages', function () {
    $this->get('/')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('allows scripts only from our origin or with a fresh per-request nonce', function () {
    $policy = $this->get('/')->headers->get('Content-Security-Policy');

    expect($policy)->toStartWith("base-uri 'self'; object-src 'none'; frame-ancestors 'self'; script-src 'self' 'nonce-")
        ->and($policy)->toContain("'unsafe-eval'")
        ->and($policy)->not->toContain("'unsafe-inline'")
        ->and(cspNonce($policy))->toMatch('/^[A-Za-z0-9+\/=_-]{16,}$/');

    $again = $this->get('/')->headers->get('Content-Security-Policy');
    expect(cspNonce($again))->not->toBe(cspNonce($policy));
});

it('puts the same nonce on the page\'s own scripts', function () {
    $response = $this->get('/');
    $nonce = cspNonce($response->headers->get('Content-Security-Policy'));

    preg_match_all('/<script\b[^>]*>/i', $response->getContent(), $tags);
    expect($tags[0])->not->toBeEmpty();
    foreach ($tags[0] as $tag) {
        expect($tag)->toContain('nonce="'.$nonce.'"');
    }
});

it('sends the policy on admin pages and the API too', function () {
    $this->actingAs(schoolAdmin())->get('/admin')->assertOk()->assertHeader('Content-Security-Policy');
    $this->getJson('/api/v1/school')->assertHeader('Content-Security-Policy');
});

it('only includes subdomains in HSTS on the platform\'s own domain', function () {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'school.edu.np', 'verified_at' => now()]);
    HostResolver::forget('school.edu.np');

    $this->get('https://test.localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    $this->get('https://school.edu.np/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $this->get('http://test.localhost/')->assertHeaderMissing('Strict-Transport-Security');
});
