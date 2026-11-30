<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A platform support session, open or ended (App\Services\Platform\SupportSession). Not tenant-scoped:
 * the scheduled support:end-expired command reads every school's.
 */
class SupportSessionRecord extends Model
{
    protected $table = 'support_sessions';

    public $timestamps = false;

    protected $fillable = ['school_id', 'user_id', 'platform_user_id', 'platform_user', 'session_id', 'started_at', 'expires_at', 'ended_at', 'end_reason'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /** Not ended, and past its time limit. */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNull('ended_at')->where('expires_at', '<=', now());
    }
}
