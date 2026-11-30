<?php

namespace App\Models\Fees;

use App\Enums\Fees\FeeFrequency;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A kind of fee (tuition, exam, admission …) charged monthly, once a year or once only. */
class FeeHead extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'frequency', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['frequency' => FeeFrequency::class, 'is_active' => 'boolean'];
    }

    public function structures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** The school's head with this name, created (active, at the end of the list) if it does not exist yet. */
    public static function ensure(string $name, FeeFrequency $frequency): self
    {
        return self::firstOrCreate(['name' => $name], ['frequency' => $frequency, 'is_active' => true, 'sort_order' => 90]);
    }
}
