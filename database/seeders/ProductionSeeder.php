<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\School;
use App\Services\SchoolProvisioner;
use Illuminate\Database\Seeder;

/**
 * Safe to run on production at any time: adds the default plans if missing and
 * tops up every school's defaults. Never overwrites edited values.
 * Plan prices are placeholders; set real prices in the database or console.
 */
class ProductionSeeder extends Seeder
{
    public const WEBSITE_BASIC = ['news', 'notices', 'events', 'gallery', 'admissions'];

    public function run(): void
    {
        $all = array_keys(array_filter(config('modules'), fn ($m) => ! ($m['core'] ?? false)));

        foreach ([
            ['key' => 'basic', 'name' => 'Website Basic', 'price_npr' => 15000, 'modules' => self::WEBSITE_BASIC, 'storage_quota_mb' => 1024],
            ['key' => 'standard', 'name' => 'Website Standard', 'price_npr' => 30000, 'modules' => [...self::WEBSITE_BASIC, 'academics', 'team', 'facilities', 'achievements', 'testimonials'], 'storage_quota_mb' => 5120],
            // all_modules: also every module added to the catalogue later (the list is kept for reference).
            ['key' => 'premium', 'name' => 'Premium (website + apps + school management)', 'price_npr' => 75000, 'modules' => $all, 'all_modules' => true, 'storage_quota_mb' => 20480],
        ] as $plan) {
            Plan::firstOrCreate(['key' => $plan['key']], [...$plan, 'billing_cycle' => 'yearly']);
        }

        $provisioner = app(SchoolProvisioner::class);
        School::query()->each(fn (School $school) => $provisioner->seedDefaults($school));
    }
}
