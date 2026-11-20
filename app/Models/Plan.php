<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = ['name', 'key', 'price_npr', 'billing_cycle', 'modules', 'storage_quota_mb', 'is_active'];

    protected function casts(): array
    {
        return ['modules' => 'array', 'is_active' => 'boolean'];
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }
}
