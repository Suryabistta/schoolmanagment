<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use BelongsToSchool, HasSlug, Publishable, SoftDeletes;

    protected $fillable = ['title', 'slug', 'description', 'image', 'location', 'starts_at', 'ends_at', 'is_cancelled', 'status', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['description' => CleanHtml::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_cancelled' => 'boolean'];
    }

    public function albums(): HasMany
    {
        return $this->hasMany(GalleryAlbum::class);
    }

    /** Has not finished yet (multi-day events stay "upcoming" until their end). */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('starts_at', '>=', now())->orWhere('ends_at', '>=', now()))
            ->orderBy('starts_at');
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('starts_at', '<', now())
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '<', now()))
            ->orderByDesc('starts_at');
    }

    public function isUpcoming(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->gte(now());
    }

    public function isMultiDay(): bool
    {
        return $this->ends_at && ! $this->ends_at->isSameDay($this->starts_at);
    }

    public function imageUrl(): ?string
    {
        return MediaService::url($this->image);
    }
}
