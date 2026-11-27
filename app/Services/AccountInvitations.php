<?php

namespace App\Services;

use App\Enums\Role;
use App\Jobs\SendAccountInvitationSms;
use App\Mail\AccountInvitation;
use App\Models\User;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * "Set your password" links for staff accounts, sent by email and/or SMS instead of a password the
 * admin types and passes on by hand.
 *
 * A link is a signed URL for the school host it was made on, valid for VALID_DAYS. It also carries a
 * fingerprint of the account's password hash, invited_at, email and mobile number, so it stops working
 * once a password is set, every new invitation ends the previous one, and correcting a mistyped email
 * or number ends the link that went to the wrong person.
 * The link opens the account to whoever holds it, so it is never written to the SMS log.
 * Signed links (not password-broker tokens) because phone-only accounts have no email for a token,
 * and broker tokens last 60 minutes, too short for someone who reads the message the next day.
 */
class AccountInvitations
{
    public const VALID_DAYS = 7;

    public function __construct(private SmsService $sms, private AuditLogger $audit) {}

    /**
     * Creates a sign-in account for the current school. With a temporary password, its owner must
     * pick their own at first sign-in; without one, it gets an unknown password and an invitation.
     *
     * @param  array{name: string, email?: ?string, phone?: ?string, role: Role|string}  $attributes
     * @return array{0: User, 1: list<'email'|'sms'>} the account and how the invitation was sent
     */
    public function createAccount(array $attributes, ?string $temporaryPassword = null): array
    {
        $user = User::create([
            'name' => $attributes['name'],
            'email' => $attributes['email'] ?? null,
            'phone' => $attributes['phone'] ?? null,
            'role' => $attributes['role'],
            'password' => $temporaryPassword ?? self::unknownPassword(),
            'is_active' => true,
        ]);
        $this->audit->log('user.created', $user, ['email' => $user->email, 'role' => $user->role->value]);

        if ($temporaryPassword !== null) {
            $user->forceFill(['must_change_password' => true])->save();

            return [$user, []];
        }

        return [$user, $this->send($user)];
    }

    /** "Sent by email and SMS." for a flash message, or null when nothing could be sent. */
    public static function describe(array $channels): ?string
    {
        return match (true) {
            $channels === ['email', 'sms'] => __('A sign-in link was sent by email and SMS.'),
            $channels === ['email'] => __('A sign-in link was sent by email.'),
            $channels === ['sms'] => __('A sign-in link was sent by SMS.'),
            default => null,
        };
    }

    /**
     * Prepares the account and sends the link: by email when it has one, and by SMS when it has a
     * mobile number and the school's SMS gateway is set up.
     *
     * @return list<'email'|'sms'> the channels used (empty: nothing could be sent)
     */
    public function send(User $user): array
    {
        $user->forceFill(['invited_at' => now()])->save();
        $link = $this->link($user);
        $schoolName = (string) setting('school_name', current_school()?->name);
        $sent = [];

        if ($user->email) {
            // Addressed to the account, so the email is in their language (User::preferredLocale()), also from the queue.
            Mail::to($user)->queue(new AccountInvitation($schoolName, $user->name, (string) $user->signInName(), $link, self::VALID_DAYS));
            $sent[] = 'email';
        }

        if ($user->phone && $this->canSendSms()) {
            $message = fn (string $linkText) => __(':school: set your password for the school admin here (valid :days days): :link', [
                'school' => Str::limit($schoolName, 40, ''), 'days' => self::VALID_DAYS, 'link' => $linkText,
            ]);
            // The log (read by school staff and by read-only platform support) keeps the text without the link.
            $log = $this->sms->queue($user->phone, $message(__('[sign-in link]')), 'account_invitation', $user->name, 'staff');
            if ($log->status === 'queued') {
                SendAccountInvitationSms::dispatch(current_school()->id, $log->id, $message($link))->afterCommit();
                $sent[] = 'sms';
            }
        }

        $this->audit->log('user.invited', $user, ['channels' => $sent]);

        return $sent;
    }

    /** A brand-new account starts with a random password nobody knows, until its owner picks one. */
    public static function unknownPassword(): string
    {
        return Str::password(48);
    }

    public function canSendSms(): bool
    {
        return module_enabled('messaging') && $this->sms->isConfigured();
    }

    public function link(User $user): string
    {
        return URL::temporarySignedRoute('admin.invitation.show', now()->addDays(self::VALID_DAYS), [
            'user' => $user->id,
            'v' => $this->fingerprint($user),
        ]);
    }

    /** True while the link's fingerprint still matches: no password set, no newer invitation and the same email and number. */
    public function isCurrent(User $user, string $fingerprint): bool
    {
        return $user->invited_at !== null && hash_equals($this->fingerprint($user), $fingerprint);
    }

    private function fingerprint(User $user): string
    {
        $state = json_encode([$user->getAuthPassword(), $user->invited_at?->getTimestamp(), $user->email, $user->phone], JSON_THROW_ON_ERROR);

        return substr(hash_hmac('sha256', $state, (string) config('app.key')), 0, 20);
    }
}
