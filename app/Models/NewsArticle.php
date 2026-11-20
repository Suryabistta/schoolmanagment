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

class NewsArticle extends Model
{
    use BelongsToSchool, HasSlug, Publishable, SoftDeletes;

    protected string $publishedAtColumn = 'published_at';

    protected $fillable = [
        'category_id', 'author_id', 'title', 'slug', 'excerpt', 'content', 'featured_image',
        'is_featured', 'status', 'published_at', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return ['content' => CleanHtml::class, 'is_featured' => 'boolean', 'published_at' => 'datetime'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopeLatestPublished(Builder $query): Builder
    {
        return $query->published()->orderByDesc('published_at')->orderByDesc('id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $query : $query->where(fn ($q) => $q
            ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->orWhere('excerpt', 'like', '%'.addcslashes($term, '%_\\').'%'));
    }

    public function imageUrl(): ?string
    {
        return MediaService::url($this->featured_image);
    }
}
