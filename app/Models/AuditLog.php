<?php

namespace App\Models;

use App\Tenancy\UserScope;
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

    protected $fillable = ['school_id', 'user_id', 'support_user_id', 'action', 'auditable_type', 'auditable_id', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The platform user who acted through a support session (a platform user: no school, so unscoped). */
    public function supportUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'support_user_id')->withoutGlobalScope(UserScope::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
