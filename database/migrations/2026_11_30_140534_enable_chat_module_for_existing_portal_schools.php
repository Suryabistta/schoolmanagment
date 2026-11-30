<?php

use App\Models\School;
use App\Models\SchoolModule;
use App\Services\ModuleManager;
use Illuminate\Database\Migrations\Migration;

/**
 * Parent–teacher messages used to come with the app sign-in ("portal") and are now their own module ("chat").
 * So that no school loses them, chat is switched on (a per-school override, as the console would set it) for
 * every school whose app is on today. Schools whose plan already includes chat (Premium: plans.all_modules) get
 * it from their plan and are left alone. A school that already has a chat override keeps it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $modules = app(ModuleManager::class);

        School::withTrashed()->with('plan')->each(function (School $school) use ($modules) {
            $hasOverride = SchoolModule::where('school_id', $school->id)->where('module_key', 'chat')->exists();
            $planHasChat = $school->plan?->includesModule('chat') ?? false;
            if ($hasOverride || $planHasChat || ! in_array('portal', $modules->resolve($school), true)) {
                return;
            }

            $modules->override($school, 'chat', true); // also clears the school's cached module list
        });
    }

    /** Removes the overrides this migration added (switched on, by nobody). */
    public function down(): void
    {
        $schoolIds = SchoolModule::where('module_key', 'chat')->where('enabled', true)->whereNull('changed_by')->pluck('school_id');
        $modules = app(ModuleManager::class);

        School::withTrashed()->whereIn('id', $schoolIds)->each(fn (School $school) => $modules->override($school, 'chat', null));
    }
};
