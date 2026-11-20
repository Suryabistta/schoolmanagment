<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class GalleryAlbum extends Model
{
    use BelongsToSchool, HasSlug, Publishable, SoftDeletes;

    protected $fillable = ['category_id', 'event_id', 'title', 'slug', 'description', 'cover_image_id', 'album_date', 'status', 'sort_order'];

    protected function casts(): array
    {
        return ['album_date' => 'date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'category_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GalleryImage::class, 'album_id')->orderBy('sort_order')->orderBy('id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(GalleryImage::class, 'cover_image_id');
    }

    /** Explicit cover, else the first photo in the album. */
    public function firstImage(): HasOne
    {
        return $this->hasOne(GalleryImage::class, 'album_id')->where('type', 'image')->orderBy('sort_order')->orderBy('id');
    }

    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderByDesc('album_date')->orderByDesc('id');
    }

    public function coverUrl(): ?string
    {
        return ($this->cover ?? $this->firstImage)?->thumbUrl();
    }
}
