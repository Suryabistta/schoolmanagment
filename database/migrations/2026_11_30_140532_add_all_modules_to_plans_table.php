<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A plan with all_modules switches on every module in the catalogue (ModuleManager::resolve()), including
 * modules added after the plan was made, so Premium never falls behind config/modules.php. Its `modules`
 * list is then ignored. Per-school overrides still win.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->boolean('all_modules')->default(false)->after('modules');
        });

        DB::table('plans')->where('key', 'premium')->update(['all_modules' => true]);

        // Premium schools gain the modules their plan was missing now, not when ModuleManager's cached list expires.
        $premium = DB::table('plans')->where('key', 'premium')->pluck('id');
        DB::table('schools')->whereIn('plan_id', $premium)->pluck('id')
            ->each(fn (int $schoolId) => Cache::forget("school:{$schoolId}:modules"));
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('all_modules');
        });
    }
};
