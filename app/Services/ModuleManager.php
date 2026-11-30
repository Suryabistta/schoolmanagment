<?php

namespace App\Services;

use App\Models\School;
use App\Models\SchoolModule;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Decides which modules a school can use:
 * core modules + the plan's modules (every module for a plan with all_modules, see
 * Plan::includesModule()), then per-school overrides, then dependency checks.
 * Modules not built yet ("available" => false) are never enabled.
 */
class ModuleManager
{
    public function __construct(private CurrentSchool $current) {}

    /** @return array<string, array{name: string, group: string, core?: bool, depends?: list<string>, available?: bool}> */
    public function catalogue(): array
    {
        return config('modules');
    }

    public function exists(string $key): bool
    {
        return array_key_exists($key, $this->catalogue());
    }

    public function enabled(string $key, ?School $school = null): bool
    {
        if (! $this->exists($key)) {
            throw new InvalidArgumentException("Unknown module [{$key}].");
        }

        $school ??= $this->current->get();

        return $school !== null && in_array($key, $this->enabledFor($school), true);
    }

    /** @return list<string> */
    public function enabledFor(School $school): array
    {
        return Cache::remember($this->cacheKey($school), 600, fn () => $this->resolve($school));
    }

    /** @return list<string> */
    public function resolve(School $school): array
    {
        $catalogue = $this->catalogue();
        $overrides = SchoolModule::where('school_id', $school->id)->pluck('enabled', 'module_key');

        $on = [];
        foreach ($catalogue as $key => $module) {
            if (($module['available'] ?? true) === false) {
                continue;
            }

            $wanted = ($module['core'] ?? false)
                || ($overrides[$key] ?? $school->plan?->includesModule($key) ?? false);

            if ($wanted) {
                $on[$key] = true;
            }
        }

        // Drop modules whose dependencies are off (repeat until stable for chains).
        do {
            $changed = false;
            foreach (array_keys($on) as $key) {
                foreach ($catalogue[$key]['depends'] ?? [] as $dependency) {
                    if (! isset($on[$dependency])) {
                        unset($on[$key]);
                        $changed = true;
                    }
                }
            }
        } while ($changed);

        return array_keys($on);
    }

    /** Set a per-school override; null removes it (back to the plan default). */
    public function override(School $school, string $key, ?bool $enabled, ?int $changedBy = null): void
    {
        if (! $this->exists($key) || ($this->catalogue()[$key]['core'] ?? false)) {
            throw new InvalidArgumentException("Module [{$key}] cannot be overridden.");
        }

        if ($enabled === null) {
            SchoolModule::where('school_id', $school->id)->where('module_key', $key)->delete();
        } else {
            // Composite primary key, so upsert rather than updateOrCreate.
            SchoolModule::upsert(
                [['school_id' => $school->id, 'module_key' => $key, 'enabled' => $enabled, 'changed_by' => $changedBy, 'created_at' => now(), 'updated_at' => now()]],
                ['school_id', 'module_key'],
                ['enabled', 'changed_by', 'updated_at'],
            );
        }

        $this->flush($school);
    }

    public function flush(School $school): void
    {
        Cache::forget($this->cacheKey($school));
    }

    private function cacheKey(School $school): string
    {
        return "school:{$school->id}:modules";
    }
}
