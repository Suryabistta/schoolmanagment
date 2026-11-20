<?php

namespace App\Models;

use App\Support\NepaliDate;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A school's academic session, named by its Bikram Sambat year (e.g. "2083", usually Baisakh–Chaitra).
 * Dates are stored in AD. Exactly one year per school should be current; use makeCurrent().
 */
class AcademicYear extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'starts_on', 'ends_on', 'is_current'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('starts_on');
    }

    /** Mark this year current and clear the flag on every other year of the school. */
    public function makeCurrent(): void
    {
        DB::transaction(function () {
            static::whereKeyNot($this->id)->where('is_current', true)->update(['is_current' => false]);
            $this->forceFill(['is_current' => true])->save();
        });
    }

    /** e.g. "14 Apr 2026 – 13 Apr 2027 (1 Baisakh 2083 – 31 Chaitra 2083 BS)" depending on the date setting. */
    public function rangeLabel(): string
    {
        return NepaliDate::format($this->starts_on).' – '.NepaliDate::format($this->ends_on);
    }
}
