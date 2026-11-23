<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    use BelongsToSchool, HasTranslations;

    protected $fillable = ['heading', 'description', 'image', 'primary_label', 'primary_url', 'secondary_label', 'secondary_url', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return MediaService::url($this->image);
    }
}
