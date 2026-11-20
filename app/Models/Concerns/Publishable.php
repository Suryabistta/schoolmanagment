<?php

namespace App\Models\Concerns;

use App\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Status-based publishing. Models with a "published_at" column (set
 * $publishedAtColumn) also support scheduling: content stays hidden
 * until that time, without needing a cron job.
 */
trait Publishable
{
    public function initializePublishable(): void
    {
        $this->mergeCasts(['status' => PublishStatus::class]);
    }

    public function scopePublished(Builder $query): Builder
    {
        $query->where($this->qualifyColumn('status'), PublishStatus::Published);

        if ($column = $this->publishedAtColumn ?? null) {
            $query->whereNotNull($this->qualifyColumn($column))
                ->where($this->qualifyColumn($column), '<=', now());
        }

        return $query;
    }

    public function isPublished(): bool
    {
        if ($this->status !== PublishStatus::Published) {
            return false;
        }

        $column = $this->publishedAtColumn ?? null;

        return ! $column || ($this->{$column} && $this->{$column}->lte(now()));
    }
}
