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
    use BelongsToSchool, HasSlug, SoftDeletes;
    use Publishable {
        scopePublished as scopePublishedToAnyAudience;
    }

    protected string $publishedAtColumn = 'published_at';

    protected $fillable = ['category_id', 'school_class_id', 'section_id', 'title', 'slug', 'description', 'attachment', 'is_pinned', 'status', 'published_at', 'expires_at'];

    protected function casts(): array
    {
        return ['description' => CleanHtml::class, 'is_pinned' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'date'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(NoticeCategory::class, 'category_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function isForEveryone(): bool
    {
        return $this->school_class_id === null && $this->section_id === null;
    }

    /**
     * Published AND meant for everyone. This is what the public website, public API, sitemap and
     * school-wide push use, so a class-only notice can never leak there.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $this->scopePublishedToAnyAudience($query)
            ->whereNull($this->qualifyColumn('school_class_id'))
            ->whereNull($this->qualifyColumn('section_id'));
    }

    /** Published notices a student's family may see: everyone's, plus their class's and section's. */
    public function scopeVisibleToEnrollment(Builder $query, ?Enrollment $enrollment): Builder
    {
        $this->scopePublishedToAnyAudience($query);

        return $query->where(function (Builder $q) use ($enrollment) {
            $q->where(fn ($q) => $q->whereNull('school_class_id')->whereNull('section_id'));
            if ($enrollment) {
                $q->orWhere(fn ($q) => $q->where('school_class_id', $enrollment->school_class_id)->whereNull('section_id'))
                    ->orWhere('section_id', $enrollment->section_id);
            }
        });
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
