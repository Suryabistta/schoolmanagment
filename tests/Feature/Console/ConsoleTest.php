<?php

use App\Enums\Role;
use App\Models\NewsCategory;
use App\Models\NoticeCategory;
use App\Models\Page;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolDomain;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Services\ModuleManager;
use App\Support\Totp;
use App\Tenancy\CurrentSchool;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->plan = Plan::firstOrCreate(['key' => 'all'], ['name' => 'All', 'modules' => []]);
    $this->actAsConsole();
});

it('redirects guests to the console login', function () {
    $this->get('/')->assertRedirect('http://admin.localhost/login');
});

it('lets the platform owner sign in with their password and an authenticator code', function () {
    $owner = platformOwner(['email' => 'owner@example.com']);

    $this->post('/login', ['email' => 'owner@example.com', 'password' => 'password'])->assertRedirect('http://admin.localhost/two-factor-challenge');
    $this->assertGuest();
    $this->post('/two-factor-challenge', ['code' => Totp::code(UserFactory::TWO_FACTOR_SECRET, Totp::timeStep())])->assertRedirect('http://admin.localhost');
    $this->assertAuthenticatedAs($owner);
    $this->get('/')->assertOk()->assertSee('Overview');
});

it('emails a platform user a reset link for the console, named after the platform', function () {
    Notification::fake();
    $owner = platformOwner(['email' => 'owner@example.com']);

    $this->post('/forgot-password', ['email' => 'owner@example.com'])->assertSessionHas('status');

    Notification::assertSentTo($owner, ResetPasswordLink::class, fn (ResetPasswordLink $n) => str_starts_with($n->url, 'http://admin.localhost/reset-password/')
        && $n->senderName === config('app.name'));
});

it('does not let school users sign in to the console', function () {
    app(CurrentSchool::class)->run($this->school, fn () => schoolAdmin(['email' => 'school@example.com']));

    $this->post('/login', ['email' => 'school@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('does not serve school pages on the console host', function () {
    $this->get('/news')->assertNotFound();
    $this->get('/admin/login')->assertNotFound();
});

it('creates a school with its defaults and first admin', function () {
    $this->actingAs(platformOwner())->post('/schools', [
        'name' => 'Janata Secondary School',
        'subdomain' => 'Janata',
        'plan_id' => $this->plan->id,
        'status' => 'active',
        'admin_name' => 'Head Teacher',
        'admin_email' => 'head@janata.edu.np',
        'admin_password' => 'StrongPass123',
    ])->assertSessionHasNoErrors();

    $school = School::firstWhere('subdomain', 'janata');
    expect($school)->not->toBeNull();

    app(CurrentSchool::class)->run($school, function () {
        expect(NoticeCategory::count())->toBe(count(NoticeCategory::DEFAULTS))
            ->and(Page::where('slug', Page::PRINCIPAL_MESSAGE)->exists())->toBeTrue()
            ->and(User::firstWhere('email', 'head@janata.edu.np')->role)->toBe(Role::SchoolAdmin)
            ->and(setting('school_name'))->toBe('Janata Secondary School')
            ->and(NewsCategory::count())->toBe(0);
    });
});

it('rejects reserved, invalid and duplicate subdomains', function (string $subdomain) {
    $this->actingAs(platformOwner())->post('/schools', [
        'name' => 'X', 'subdomain' => $subdomain, 'plan_id' => $this->plan->id, 'status' => 'active',
        'admin_name' => 'X', 'admin_email' => 'x@example.com', 'admin_password' => 'StrongPass123',
    ])->assertSessionHasErrors('subdomain');
})->with(['admin', 'api', 'test', '-bad', 'bad-', 'has space', 'a.b', 'ab']);

it('switches a module on and off for one school', function () {
    config(['modules.planned' => ['name' => 'Planned', 'group' => 'Test', 'available' => false]]);
    $this->actingAs(platformOwner())
        ->put("/schools/{$this->school->id}/modules", ['modules' => ['gallery' => 'off', 'news' => 'plan', 'website' => 'off', 'planned' => 'on']])
        ->assertRedirect();

    $enabled = fn (string $m) => app(ModuleManager::class)->enabled($m, $this->school);

    expect($enabled('gallery'))->toBeFalse()      // overridden off
        ->and($enabled('news'))->toBeTrue()       // follows plan
        ->and($enabled('website'))->toBeTrue()    // core: cannot be turned off
        ->and($enabled('planned'))->toBeFalse(); // not built yet: cannot be turned on

    $this->actAsSchool($this->school);
    $this->get('/gallery')->assertNotFound();
});

it('adds, verifies and promotes a custom domain', function () {
    $owner = platformOwner();

    $this->actingAs($owner)->post("/schools/{$this->school->id}/domains", ['domain' => 'https://www.Test-School.edu.np/'])->assertSessionHasNoErrors();
    $domain = SchoolDomain::firstWhere('domain', 'www.test-school.edu.np');
    expect($domain)->not->toBeNull()->and($domain->isVerified())->toBeFalse();

    $this->actingAs($owner)->post("/schools/{$this->school->id}/domains/{$domain->id}/verify", ['manual' => 1]);
    $this->actingAs($owner)->post("/schools/{$this->school->id}/domains/{$domain->id}/primary");

    expect($domain->fresh()->is_primary)->toBeTrue()
        ->and($this->school->fresh()->canonicalHost())->toBe('www.test-school.edu.np');
});

it('rejects platform subdomains and malformed custom domains', function (string $domain) {
    $this->actingAs(platformOwner())->post("/schools/{$this->school->id}/domains", ['domain' => $domain])->assertSessionHasErrors('domain');
})->with(['test.localhost', 'localhost', 'not a domain', 'x']);

it('cannot act on another school\'s domain through a mismatched URL', function () {
    $other = $this->makeSchool('other');
    $domain = SchoolDomain::create(['school_id' => $other->id, 'domain' => 'other.edu.np']);

    $this->actingAs(platformOwner())->delete("/schools/{$this->school->id}/domains/{$domain->id}")->assertNotFound();
    expect(SchoolDomain::find($domain->id))->not->toBeNull();
});

it('suspends a school', function () {
    $this->actingAs(platformOwner())->put("/schools/{$this->school->id}", [
        'name' => $this->school->name, 'subdomain' => 'test', 'plan_id' => $this->plan->id, 'status' => 'suspended',
    ])->assertSessionHasNoErrors();

    $this->actAsSchool($this->school->fresh());
    $this->get('/')->assertStatus(503);
});

it('shows a school\'s detail page, including trial date, modules and domains', function () {
    config(['modules.planned' => ['name' => 'Planned', 'group' => 'Test', 'available' => false]]);
    $this->school->update(['status' => 'trial', 'trial_ends_at' => now()->addDays(10)]);
    SchoolDomain::create(['school_id' => $this->school->id, 'domain' => 'pending.edu.np']);

    $this->actingAs(platformOwner())->get("/schools/{$this->school->id}")
        ->assertOk()
        ->assertSee('Trial ends')
        ->assertSee('BS')
        ->assertSee('pending.edu.np')
        ->assertSee('Coming soon');
});

it('says when a school\'s plan includes every module', function () {
    $premium = Plan::create(['key' => 'premium-test', 'name' => 'Premium', 'modules' => [], 'all_modules' => true]);
    $this->school->update(['plan_id' => $premium->id]);

    $this->actingAs(platformOwner())->get("/schools/{$this->school->id}")
        ->assertOk()
        ->assertSee('Includes every module')
        ->assertSee('Included in plan, needs Parent &amp; staff mobile app sign-in', false) // chat, from the plan
        ->assertDontSee('Not in plan');

    $this->school->update(['plan_id' => Plan::create(['key' => 'website-test', 'name' => 'Website', 'modules' => ['news']])->id]);
    $this->actingAs(platformOwner())->get("/schools/{$this->school->id}")
        ->assertOk()
        ->assertDontSee('Includes every module')
        ->assertSee('Not in plan');
});

it('lists and searches schools', function () {
    $this->makeSchool('janata', ['name' => 'Janata School']);

    $this->actingAs(platformOwner())->get('/schools?q=jan')->assertOk()->assertSee('Janata School')->assertDontSee('Test School');
    $this->actingAs(platformOwner())->get('/schools/create')->assertOk();
    $this->actingAs(platformOwner())->get("/schools/{$this->school->id}/edit")->assertOk();
});
