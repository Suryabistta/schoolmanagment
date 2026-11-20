<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notice extends Model
{
    use BelongsToSchool, HasSlug, Publishable, SoftDeletes;

    protected string $publishedAtColumn = 'published_at';

    protected $fillable = ['category_id', 'title', 'slug', 'description', 'attachment', 'is_pinned', 'status', 'published_at', 'expires_at'];

    protected function casts(): array
    {
        return ['description' => CleanHtml::class, 'is_pinned' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NoticeCategory::class, 'category_id');
    }

    /** Not yet expired: no expiry date, or it expires today or later. */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()));
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('expires_at', '<', today());
    }

    /** Pinned first, then newest. */
    public function scopeForListing(Builder $query): Builder
    {
        return $query->published()->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $query : $query->where('title', 'like', '%'.addcslashes($term, '%_\\').'%');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    public function attachmentUrl(): ?string
    {
        return MediaService::url($this->attachment);
    }
}
