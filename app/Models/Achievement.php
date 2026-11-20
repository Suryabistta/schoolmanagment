<?php

namespace App\Models;

use App\Enums\AchievementCategory;
use App\Models\Concerns\Publishable;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Achievement extends Model
{
    use BelongsToSchool, Publishable, SoftDeletes;

    protected $fillable = ['title', 'category', 'description', 'achieved_on', 'image', 'is_highlighted', 'status', 'sort_order'];

    protected function casts(): array
    {
        return ['category' => AchievementCategory::class, 'achieved_on' => 'date', 'is_highlighted' => 'boolean'];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('achieved_on')->orderByDesc('id');
    }

    public function imageUrl(): ?string
    {
        return MediaService::url($this->image);
    }
}
