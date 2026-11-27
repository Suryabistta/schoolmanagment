<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use App\Tenancy\UserScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One whole-school data export (App\Services\Privacy\SchoolDataExporter). School-scoped like every other
 * school row; the console reads it through School::dataExports(). Only the requester may download it,
 * and the archive is deleted EXPIRES_AFTER_DAYS after it is ready (data:prune-exports).
 */
class DataExport extends Model
{
    use BelongsToSchool;

    public const PENDING = 'pending';

    public const RUNNING = 'running';

    public const READY = 'ready';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    public const REASON_REQUEST = 'request';

    /** Made automatically when the school was closed from the console. */
    public const REASON_CLOSURE = 'closure';

    protected $fillable = ['requested_by', 'reason'];

    protected $attributes = ['status' => self::PENDING, 'reason' => self::REASON_REQUEST, 'encrypted' => false, 'download_count' => 0];

    protected function casts(): array
    {
        return [
            'encrypted' => 'boolean',
            'summary' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'expires_at' => 'datetime',
            'downloaded_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withoutGlobalScope(UserScope::class);
    }

    /** Still being made: a second request for the same school waits for it. */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->whereIn('status', [self::PENDING, self::RUNNING]);
    }

    public function isReady(): bool
    {
        return $this->status === self::READY && $this->path !== null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isInProgress(): bool
    {
        return in_array($this->status, [self::PENDING, self::RUNNING], true);
    }

    public function isRequestedBy(?User $user): bool
    {
        return $user !== null && $this->requested_by !== null && (int) $this->requested_by === $user->id;
    }

    /** "School data export" as shown to people: the status in their language. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING => __('Waiting to start'),
            self::RUNNING => __('Being prepared'),
            self::READY => __('Ready'),
            self::FAILED => __('Failed'),
            default => __('Deleted'),
        };
    }
}
