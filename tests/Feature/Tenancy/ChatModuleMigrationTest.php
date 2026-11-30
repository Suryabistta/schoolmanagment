<?php

use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolModule;
use App\Services\ModuleManager;

/** Runs the data migration that keeps parent–teacher messages on for schools that had the app. */
function runChatMigration(): void
{
    (require database_path('migrations/2026_11_30_140534_enable_chat_module_for_existing_portal_schools.php'))->up();
}

/** A school on a plan with these modules (not chat: plans made before the chat module existed). */
function schoolOnPlan(string $subdomain, array $modules, bool $allModules = false): School
{
    $plan = Plan::create(['key' => "plan-{$subdomain}", 'name' => ucfirst($subdomain), 'modules' => $modules, 'all_modules' => $allModules]);

    return test()->makeSchool($subdomain, ['plan_id' => $plan->id]);
}

it('switches messages on for every school whose app is on, and for no other', function () {
    $withApp = schoolOnPlan('withapp', ['students', 'api', 'portal']);
    $websiteOnly = schoolOnPlan('website', ['news']);
    $appForcedOn = schoolOnPlan('forced', ['students', 'api']);
    app(ModuleManager::class)->override($appForcedOn, 'portal', true);
    $appForcedOff = schoolOnPlan('switchedoff', ['students', 'api', 'portal']);
    app(ModuleManager::class)->override($appForcedOff, 'portal', false);
    $modules = app(ModuleManager::class);
    expect($modules->enabled('chat', $withApp))->toBeFalse();

    runChatMigration();

    expect($modules->enabled('chat', $withApp))->toBeTrue()
        ->and($modules->enabled('chat', $appForcedOn))->toBeTrue()
        ->and($modules->enabled('chat', $websiteOnly))->toBeFalse()
        ->and($modules->enabled('chat', $appForcedOff))->toBeFalse()
        ->and(SchoolModule::where('module_key', 'chat')->pluck('school_id')->sort()->values()->all())->toBe([$withApp->id, $appForcedOn->id]);
});

it('leaves schools on a plan with every module, and a choice already made, alone', function () {
    $premium = schoolOnPlan('premium', [], allModules: true);
    $chosenOff = schoolOnPlan('chosen', ['students', 'api', 'portal']);
    app(ModuleManager::class)->override($chosenOff, 'chat', false);

    runChatMigration();

    expect(SchoolModule::where('school_id', $premium->id)->where('module_key', 'chat')->exists())->toBeFalse()
        ->and(app(ModuleManager::class)->enabled('chat', $premium))->toBeTrue()
        ->and(app(ModuleManager::class)->enabled('chat', $chosenOff))->toBeFalse();
});
