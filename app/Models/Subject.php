<?php

namespace App\Models;

use App\Enums\SubjectKind;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subject taught in a class, with NEB-style theory/practical full and pass marks and credit hours.
 * Compulsory subjects are taken by the whole class; electives only by students who chose them
 * (elective_choices). Electives in the same elective_group share elective_picks (students pick N).
 */
class Subject extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_class_id', 'name', 'name_np', 'code', 'kind', 'elective_group', 'elective_picks', 'credit_hours',
        'theory_full_marks', 'theory_pass_marks', 'practical_full_marks', 'practical_pass_marks', 'sort_order',
    ];

    /** Mirrors the column default so new (unsaved) subjects read as compulsory. */
    protected $attributes = ['kind' => 'compulsory'];

    protected function casts(): array
    {
        return [
            'credit_hours' => 'float', 'theory_full_marks' => 'float', 'theory_pass_marks' => 'float',
            'practical_full_marks' => 'float', 'practical_pass_marks' => 'float', 'sort_order' => 'integer',
            'kind' => SubjectKind::class, 'elective_picks' => 'integer',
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

    public function electiveChoices(): HasMany
    {
        return $this->hasMany(ElectiveChoice::class);
    }

    public function isElective(): bool
    {
        return $this->kind === SubjectKind::Elective;
    }

    /** Students must pick elective_picks subjects from this subject's group. */
    public function isInGroup(): bool
    {
        return $this->isElective() && filled($this->elective_group);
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
