<?php

namespace App\Services\Platform;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A platform owner's visit to a school's admin as its school admin (Console\SupportAccessController →
 * Admin\SupportSessionController). It is read-only and ends by itself after MAX_MINUTES (both enforced
 * by EnforceSupportSession), and every audit entry written meanwhile names the platform user.
 */
class SupportSession
{
    public const MAX_MINUTES = 30;

    private const KEY = 'support_session';

    /** Marks the (freshly regenerated) session as support by this platform user. */
    public function begin(Request $request, User $platformUser): void
    {
        $request->session()->put(self::KEY, [
            'user_id' => $platformUser->id,
            'by' => $platformUser->name.' ('.$platformUser->email.')',
            'started_at' => now()->getTimestamp(),
        ]);
    }

    /** @return array{user_id: int, by: string, started_at: int}|null */
    public function current(?Request $request = null): ?array
    {
        $request ??= request();
        $support = $request->hasSession() ? $request->session()->get(self::KEY) : null;

        return is_array($support) ? $support : null;
    }

    public function platformUserId(?Request $request = null): ?int
    {
        return $this->current($request)['user_id'] ?? null;
    }

    public function secondsLeft(?Request $request = null): int
    {
        $startedAt = (int) ($this->current($request)['started_at'] ?? 0);

        return max(0, $startedAt + self::MAX_MINUTES * 60 - now()->getTimestamp());
    }

    /**
     * Records the end (still signed in as the school admin, so the entry names the platform user) and
     * signs out. $reason: "ended" (the button), "signed_out" (Sign out) or "expired" (time cap).
     */
    public function end(Request $request, AuditLogger $audit, string $reason): void
    {
        $support = $this->current($request);
        if ($support !== null) {
            $audit->log('support.session_ended', $request->user(), [
                'platform_user' => $support['by'],
                'reason' => $reason,
                'minutes' => (int) ceil((now()->getTimestamp() - $support['started_at']) / 60),
            ]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
