<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use SensitiveParameter;

/**
 * The "reset your password" email, sent by the queue worker so the forgot-password form never waits on
 * the mail server (Auth\PasswordResetController, Admin\UserController::sendReset()).
 *
 * The link is built when the notification is made, in the request, because only the request knows the
 * school's host (the console's, for platform users); the worker just mails it. The link signs the person
 * in, so the job is encrypted in the queue. Sent to the User, so it is in their language (preferredLocale()).
 */
class ResetPasswordLink extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public string $url;

    public string $personName;

    public string $senderName;

    public function __construct(#[SensitiveParameter] string $token, User $user)
    {
        parent::__construct($token);

        $this->url = parent::resetUrl($user);
        $this->personName = $user->name;
        $this->senderName = $user->isPlatformUser()
            ? (string) config('app.name')
            : (string) setting('school_name', current_school()?->name);
        $this->afterCommit();
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Reset your password for :name', ['name' => $this->senderName]))
            ->markdown('mail.reset-password', [
                'senderName' => $this->senderName,
                'personName' => $this->personName,
                'url' => $this->url,
                'minutes' => (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]);
    }

    /** The link made in the request (see the class comment). */
    protected function resetUrl($notifiable): string
    {
        return $this->url;
    }
}
