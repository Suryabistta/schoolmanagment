<?php

namespace App\Models\Concerns;

use App\Enums\InquiryStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Shared behaviour of admission and contact inquiries. Requires REFERENCE_PREFIX. */
trait IsInquiry
{
    public function initializeIsInquiry(): void
    {
        $this->mergeCasts(['status' => InquiryStatus::class, 'notified_at' => 'datetime']);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', InquiryStatus::Closed);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
