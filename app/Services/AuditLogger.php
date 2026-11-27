<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Services\Platform\SupportSession;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    private const REDACT = ['password', 'remember_token', 'mail_password'];

    public function log(string $action, ?Model $subject = null, array $changes = []): AuditLog
    {
        foreach (self::REDACT as $key) {
            if (array_key_exists($key, $changes)) {
                $changes[$key] = '[redacted]';
            }
        }

        return AuditLog::create([
            'school_id' => app(CurrentSchool::class)->id(),
            'user_id' => auth()->id(),
            // During platform support the signed-in user is the school admin; this names who is really acting.
            'support_user_id' => app(SupportSession::class)->platformUserId(),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'changes' => $changes ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
