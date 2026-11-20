<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\Plan;
use App\Models\User;
use App\Services\SchoolProvisioner;
use App\Services\SettingsService;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Seeder;

/**
 * LOCAL DEVELOPMENT ONLY. Never run this on production; use ProductionSeeder
 * and `php artisan platform:create-owner` instead.
 *
 * Creates:
 *  - console:   http://admin.localhost:8000   owner@example.com / Password123
 *  - school 1:  http://hvs.localhost:8000     admin@example.com / editor@example.com (Password123), Premium, demo content
 *  - school 2:  http://everest.localhost:8000 everest@example.com (Password123), Basic, almost empty
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('DatabaseSeeder is for development only. Use --class=ProductionSeeder.');

            return;
        }

        $this->call(ProductionSeeder::class);
        $provisioner = app(SchoolProvisioner::class);
        $current = app(CurrentSchool::class);

        User::firstOrCreate(['email' => 'owner@example.com'], ['name' => 'Platform Owner', 'password' => 'Password123', 'role' => Role::PlatformOwner]);

        $hvs = $provisioner->create(
            ['name' => 'Himalayan Valley Secondary School', 'subdomain' => 'hvs', 'plan_id' => Plan::where('key', 'premium')->value('id')],
            ['name' => 'Dev School Admin', 'email' => 'admin@example.com', 'password' => 'Password123'],
        );
        $current->run($hvs, function () {
            app(SettingsService::class)->set([
                'tagline' => 'Nurturing Minds, Building Futures',
                'address' => 'Lalitpur, Bagmati Province, Nepal',
                'phone' => '+977-1-5550000',
                'phone_secondary' => '9801234567',
                'email' => 'info@example.edu.np',
                'admission_email' => 'admissions@example.edu.np',
                'established_year' => '2000',
                'description' => 'A community of learners committed to academic excellence, character, and service.',
            ]);
            User::create(['name' => 'Dev Editor', 'email' => 'editor@example.com', 'password' => 'Password123', 'role' => Role::Editor]);
            $this->call(DemoContentSeeder::class);
        });

        $provisioner->create(
            ['name' => 'Everest English School', 'subdomain' => 'everest', 'plan_id' => Plan::where('key', 'basic')->value('id'), 'status' => SchoolStatus::Trial, 'trial_ends_at' => now()->addDays(30)],
            ['name' => 'Everest Admin', 'email' => 'everest@example.com', 'password' => 'Password123'],
        );
    }
}
