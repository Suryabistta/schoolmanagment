<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\PageType;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Publishable;
use App\Services\MediaService;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Page extends Model
{
    use BelongsToSchool, HasSlug, Publishable, SoftDeletes;

    /** Pages the public site looks up by slug. They are seeded, and their slugs are locked in the CMS. */
    public const PRINCIPAL_MESSAGE = 'principal-message';

    public const INTRODUCTION = 'introduction';

    public const PRIVACY_POLICY = 'privacy-policy';

    protected static function booted(): void
    {
        // The footer's privacy link depends on this page's status (see SiteComposer).
        $flush = fn () => Cache::forget(school_cache_key('privacy_page_published'));
        static::saved($flush);
        static::deleted($flush);
    }

    protected $fillable = ['type', 'title', 'slug', 'excerpt', 'content', 'image', 'data', 'status', 'sort_order', 'seo_title', 'seo_description'];

    protected function casts(): array
    {
        return ['content' => CleanHtml::class, 'type' => PageType::class, 'data' => 'array'];
    }

    public function scopeOfType(Builder $query, PageType $type): Builder
    {
        return $query->where('type', $type)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return MediaService::url($this->image);
    }

    public function datum(string $key, mixed $default = null): mixed
    {
        return data_get($this->data, $key, $default);
    }
}
