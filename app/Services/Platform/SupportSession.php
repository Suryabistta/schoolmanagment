<?php

namespace App\Services\Platform;

use App\Models\AuditLog;
use App\Models\SupportSessionRecord;
use App\Models\User;
use App\Services\AuditLogger;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A platform owner's visit to a school's admin as its school admin (Console\SupportAccessController →
 * Admin\SupportSessionController). It is read-only and ends by itself after MAX_MINUTES (both enforced
 * by EnforceSupportSession), and every audit entry written meanwhile names the platform user.
 *
 * Each session also has a row in support_sessions. The in-request time limit only acts when the browser
 * comes back; for a browser that was simply closed, support:end-expired (every five minutes) writes the
 * "expired" end entry and destroys the session (endOverdue()). Whichever ends a session first claims its
 * row, so the end is recorded once.
 */
class SupportSession
{
    public const MAX_MINUTES = 30;

    private const KEY = 'support_session';

    /** Marks the (freshly regenerated) session of the signed-in school admin as support by this platform user. */
    public function begin(Request $request, User $platformUser): void
    {
        $by = $platformUser->name.' ('.$platformUser->email.')';
        $record = SupportSessionRecord::create([
            'school_id' => app(CurrentSchool::class)->getOrFail()->id,
            'user_id' => $request->user()?->id,
            'platform_user_id' => $platformUser->id,
            'platform_user' => $by,
            'session_id' => $request->session()->getId(),
            'started_at' => now(),
            'expires_at' => now()->addMinutes(self::MAX_MINUTES),
        ]);

        $request->session()->put(self::KEY, [
            'user_id' => $platformUser->id,
            'by' => $by,
            'started_at' => now()->getTimestamp(),
            'record_id' => $record->id,
        ]);
    }

    /** @return array{user_id: int, by: string, started_at: int, record_id?: int}|null */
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
        $recordId = $support['record_id'] ?? null;
        // A session begun before support_sessions existed has no row; it is recorded here as before.
        if ($support !== null && ($recordId === null || $this->claim($recordId, $reason))) {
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

    /**
     * Ends the support sessions past their time limit that nobody came back to: the same "expired" end entry
     * the browser would have written, and the session destroyed, so a browser reopened later is signed out.
     * Returns how many were ended.
     */
    public function endOverdue(): int
    {
        $ended = 0;

        // By id, not by page: rows leave the "overdue" set as they are ended.
        SupportSessionRecord::overdue()->eachById(function (SupportSessionRecord $record) use (&$ended) {
            if (! $this->claim($record->id, 'expired')) {
                return; // ended by its browser meanwhile
            }

            AuditLog::create([
                'school_id' => $record->school_id,
                'user_id' => $record->user_id,
                'support_user_id' => $record->platform_user_id,
                'action' => 'support.session_ended',
                'auditable_type' => $record->user_id ? (new User)->getMorphClass() : null,
                'auditable_id' => $record->user_id,
                'changes' => ['platform_user' => $record->platform_user, 'reason' => 'expired', 'minutes' => self::MAX_MINUTES],
            ]);
            app('session')->driver()->getHandler()->destroy($record->session_id);
            $ended++;
        });

        return $ended;
    }

    /** Marks the session's row ended, unless something else already did; true for the one that did. */
    private function claim(int $recordId, string $reason): bool
    {
        return SupportSessionRecord::whereKey($recordId)->whereNull('ended_at')
            ->update(['ended_at' => now(), 'end_reason' => $reason]) === 1;
    }
}
