<?php

namespace Tests;

use App\Models\Plan;
use App\Models\School;
use App\Services\SchoolProvisioner;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\URL;

abstract class TestCase extends BaseTestCase
{
    /** The school every feature test runs as, served at http://test.localhost. */
    public School $school;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.central_domain' => 'localhost']);

        if (isset(class_uses_recursive($this)[RefreshDatabase::class])) {
            $this->school = $this->makeSchool('test');
            $this->actAsSchool($this->school);
        }
    }

    /** A provisioned school on a plan with every available module. */
    protected function makeSchool(string $subdomain, array $attributes = []): School
    {
        $plan = Plan::firstOrCreate(['key' => 'all'], [
            'name' => 'All modules',
            'modules' => array_keys(config('modules')),
        ]);

        return app(SchoolProvisioner::class)->create(['name' => ucfirst($subdomain).' School', 'subdomain' => $subdomain, 'plan_id' => $plan->id, ...$attributes]);
    }

    /** Make both model code and HTTP requests target a school. */
    protected function actAsSchool(School $school): void
    {
        app(CurrentSchool::class)->set($school);
        $root = 'http://'.$school->subdomainHost();
        config(['app.url' => $root]);
        URL::forceRootUrl($root);
    }

    /** Make HTTP requests target the platform console (no current school). */
    protected function actAsConsole(): void
    {
        app(CurrentSchool::class)->set(null);
        $root = 'http://'.config('tenancy.console_subdomain').'.localhost';
        config(['app.url' => $root]);
        URL::forceRootUrl($root);
    }
}
