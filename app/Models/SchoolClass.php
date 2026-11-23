<?php

namespace App\Models;

use App\Enums\Stream;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A class/grade (Nursery … Grade 12). Grades 11–12 may carry a stream (faculty). */
class SchoolClass extends Model
{
    use BelongsToSchool;

    /** Standard NEB ladder offered as one-click defaults on the Classes page. */
    public const NEB_DEFAULTS = [
        'Nursery', 'LKG', 'UKG',
        'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5',
        'Grade 6', 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10',
    ];

    protected $fillable = ['name', 'stream', 'sort_order'];

    protected function casts(): array
    {
        return ['stream' => Stream::class];
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class)->orderBy('name');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('name');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** "Grade 11 (Science)" */
    public function label(): string
    {
        return $this->name.($this->stream ? ' ('.$this->stream->label().')' : '');
    }
}
