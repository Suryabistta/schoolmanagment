<?php

use App\Enums\SchoolStatus;
use App\Models\SchoolDomain;
use App\Tenancy\HostResolver;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Event;

it('serves a school on its subdomain', function () {
    $this->get('http://test.localhost/')->assertOk()->assertSee('Test School');
});

it('returns 404 for unknown hosts', function (string $url) {
    $this->get($url)->assertNotFound();
})->with(['http://nope.localhost/', 'http://localhost/', 'http://evil.example.com/', 'http://a.b.localhost/']);

it('serves a school on a verified custom domain only', function () {
    $domain = SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'www.test-school.edu.np']);
    $this->get('http://www.test-school.edu.np/')->assertNotFound();

    $domain->update(['verified_at' => now()]);
    HostResolver::forget('www.test-school.edu.np');
    $this->get('http://www.test-school.edu.np/')->assertOk()->assertSee('Test School');
});

it('does not cache unknown hosts, so a domain works as soon as it is verified', function () {
    $domain = SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'new-school.edu.np']);
    Event::fake([KeyWritten::class]);

    $this->get('http://new-school.edu.np/')->assertNotFound();
    $this->get('http://random-host.example.com/')->assertNotFound();
    $this->get('http://nope.localhost/')->assertNotFound();
    Event::assertNotDispatched(KeyWritten::class);

    $domain->update(['verified_at' => now()]);
    $this->get('http://new-school.edu.np/')->assertOk()->assertSee('Test School');
});

it('keeps serving a known host from the cache until it is forgotten', function () {
    $domain = SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'cached-school.edu.np', 'verified_at' => now()]);
    $this->get('http://cached-school.edu.np/')->assertOk();

    $domain->delete();
    $this->get('http://cached-school.edu.np/')->assertOk();

    HostResolver::forget('Cached-School.edu.np.');
    $this->get('http://cached-school.edu.np/')->assertNotFound();
});

it('redirects the subdomain to the primary custom domain', function () {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'test-school.edu.np', 'verified_at' => now(), 'is_primary' => true]);

    $this->get('http://test.localhost/news?page=2')->assertRedirect('http://test-school.edu.np/news?page=2')->assertStatus(301);
});

it('shows an unavailable page for a suspended school', function () {
    $this->school->update(['status' => SchoolStatus::Suspended]);
    HostResolver::forget('test.localhost');

    $this->get('/')->assertStatus(503)->assertSee('temporarily unavailable');
});

it('only allows TLS certificates for hosts the platform serves', function () {
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'pending.edu.np']);
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'verified.edu.np', 'verified_at' => now()]);

    $check = fn (string $d) => $this->get('/internal/tls-check?domain='.$d)->getStatusCode();

    expect($check('test.localhost'))->toBe(200)
        ->and($check('verified.edu.np'))->toBe(200)
        ->and($check('pending.edu.np'))->toBe(404)
        ->and($check('nope.localhost'))->toBe(404)
        ->and($check('evil.com'))->toBe(404);
});
