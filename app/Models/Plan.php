<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = ['name', 'key', 'price_npr', 'billing_cycle', 'modules', 'all_modules', 'storage_quota_mb', 'is_active'];

    protected function casts(): array
    {
        return ['modules' => 'array', 'all_modules' => 'boolean', 'is_active' => 'boolean'];
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    /**
     * Whether the plan switches this module on: every module for a plan with all_modules (Premium), including
     * ones added to config/modules.php after the plan was made; otherwise only those in its `modules` list.
     */
    public function includesModule(string $key): bool
    {
        return $this->all_modules || in_array($key, $this->modules ?? [], true);
    }
}
