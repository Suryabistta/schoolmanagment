<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Mail\SchoolAccountNotice;
use App\Models\School;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Platform\SchoolBilling;
use App\Tenancy\CurrentSchool;
use App\Tenancy\UserScope;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Daily: remind schools 7 days and 1 day before their trial ends, and suspend trials whose grace
 * period is over (they come back as soon as an invoice is paid, see SchoolBilling::markPaid).
 */
class CheckTrialsCommand extends Command
{
    protected $signature = 'schools:check-trials';

    protected $description = 'Send trial reminders and suspend lapsed trials';

    public function handle(AuditLogger $audit): int
    {
        $reminded = $suspended = 0;
        School::where('status', SchoolStatus::Trial)->whereNotNull('trial_ends_at')->each(function (School $school) use ($audit, &$reminded, &$suspended) {
            $left = SchoolBilling::trialDaysLeft($school);
            if (in_array($left, [7, 1], true)) {
                $this->notify($school, fn () => new SchoolAccountNotice($school, 'trial_ending', $left));
                $reminded++;
            } elseif (SchoolBilling::trialLapsed($school)) {
                $school->update(['status' => SchoolStatus::Suspended, 'suspension_reason' => 'trial_expired']);
                $audit->log('school.trial_suspended', $school);
                $this->notify($school, fn () => new SchoolAccountNotice($school, 'suspended'));
                $suspended++;
            }
        });

        $this->info("Reminders sent: {$reminded}. Schools suspended: {$suspended}.");

        return self::SUCCESS;
    }

    /**
     * One email per school admin, in their own language, and one to the school's contact address (unless
     * an admin has it) in the school's default language.
     *
     * @param  Closure(): SchoolAccountNotice  $mail  a new notice for each recipient
     */
    private function notify(School $school, Closure $mail): void
    {
        $admins = User::withoutGlobalScope(UserScope::class)
            ->where('school_id', $school->id)->where('role', Role::SchoolAdmin->value)->where('is_active', true)
            ->whereNotNull('email')
            ->get();

        foreach ($admins->unique('email') as $admin) {
            Mail::to($admin)->send($mail());
        }

        if ($school->contact_email && ! $admins->contains('email', $school->contact_email)) {
            $locale = app(CurrentSchool::class)->run($school, fn () => setting('site_locale', 'en'));
            Mail::to($school->contact_email)->locale(in_array($locale, ['en', 'ne'], true) ? $locale : 'en')->send($mail());
        }
    }
}
