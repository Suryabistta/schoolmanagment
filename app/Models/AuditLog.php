<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Not globally scoped: the platform console reads all schools' entries.
 * School-facing queries must filter with ->where('school_id', current_school()->id).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['school_id', 'user_id', 'action', 'auditable_type', 'auditable_id', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
