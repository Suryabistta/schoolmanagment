<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An exam in an academic year ("First terminal" … "Final") with its weightage in the annual result. */
class ExamTerm extends Model
{
    use BelongsToSchool;

    protected $fillable = ['academic_year_id', 'name', 'name_np', 'weightage', 'sort_order', 'starts_on', 'result_on'];

    protected function casts(): array
    {
        return [
            'weightage' => 'integer', 'sort_order' => 'integer',
            'starts_on' => 'date', 'result_on' => 'date', 'published_at' => 'datetime', 'routine_published_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function routinePublished(): bool
    {
        return $this->routine_published_at !== null;
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }
}
