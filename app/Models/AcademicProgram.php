<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicProgram extends Model
{
    use BelongsToSchool, HasSlug, Publishable, SoftDeletes;

    protected $fillable = ['name', 'slug', 'grade_range', 'summary', 'description', 'image', 'status', 'sort_order'];

    protected function casts(): array
    {
        return ['description' => CleanHtml::class];
    }

    protected function slugSource(): string
    {
        return 'name';
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return MediaService::url($this->image);
    }
}
