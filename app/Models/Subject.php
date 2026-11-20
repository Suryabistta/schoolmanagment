<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A subject taught in a class, with NEB-style theory/practical full and pass marks and credit hours. */
class Subject extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_class_id', 'name', 'name_np', 'code', 'credit_hours',
        'theory_full_marks', 'theory_pass_marks', 'practical_full_marks', 'practical_pass_marks', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'credit_hours' => 'float', 'theory_full_marks' => 'float', 'theory_pass_marks' => 'float',
            'practical_full_marks' => 'float', 'practical_pass_marks' => 'float', 'sort_order' => 'integer',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(SubjectTeacher::class);
    }

    public function hasPractical(): bool
    {
        return $this->practical_full_marks > 0;
    }

    public function fullMarks(): float
    {
        return $this->theory_full_marks + $this->practical_full_marks;
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
