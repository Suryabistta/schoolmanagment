<?php

namespace App\Models;

use App\Tenancy\UserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What is left of a school after schools:purge-closed: who closed it, when it was purged and how many
 * rows and files were deleted. Platform-level (no school_id), so it survives the purge it records.
 */
class PurgedSchool extends Model
{
    protected $fillable = ['former_school_id', 'name', 'subdomain', 'closed_at', 'closed_by', 'close_reason', 'purged_at', 'row_counts', 'file_counts'];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
            'purged_at' => 'datetime',
            'row_counts' => 'array',
            'file_counts' => 'array',
        ];
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by')->withoutGlobalScope(UserScope::class);
    }
}
