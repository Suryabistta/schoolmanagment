<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use App\Tenancy\CurrentSchool;
use App\Tenancy\UserScope;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;

/**
 * Recovery for someone who lost their authenticator app and their recovery codes, above all the platform
 * owner (the console has nobody above them to turn it off). Needs shell access to the server, so it is
 * the last resort, not a sign-in path: it turns two-factor sign-in off, signs the account out of every
 * browser and the app, and records it in the audit log (the school's, for a school account). A platform
 * user must set two-factor up again at their next sign-in (RequireTwoFactor). See docs/03 §3.
 */
#[Signature('two-factor:reset {email : The sign-in email of the account} {--force : Do not ask for confirmation (for scripts)}')]
#[Description('Turn off two-factor sign-in for an account whose authenticator is lost, and sign it out everywhere')]
class TwoFactorResetCommand extends Command
{
    public function handle(TwoFactorService $twoFactor, AuditLogger $audit, CurrentSchool $current): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::withoutGlobalScope(UserScope::class)->with('school')->where('email', $email)->first();

        if ($user === null) {
            $this->components->error("No account signs in with {$email}.");

            return self::FAILURE;
        }

        if (! $user->hasTwoFactorEnabled()) {
            $this->components->info("Two-factor sign-in is already off for {$email}. Nothing was changed.");

            return self::SUCCESS;
        }

        $where = $user->school ? "{$user->school->name} ({$user->school->subdomain})" : 'the platform console';
        $this->components->twoColumnDetail('Account', "{$user->name} <{$email}>, {$user->role?->label()}");
        $this->components->twoColumnDetail('Signs in to', $where);

        if (! $this->option('force')) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Nothing was changed. Add --force to run this without the question (for scripts).');

                return self::FAILURE;
            }
            if (! confirm('Turn off two-factor sign-in for this account and sign it out everywhere?', default: false)) {
                $this->components->warn('Nothing was changed.');

                return self::FAILURE;
            }
        }

        $twoFactor->disable($user);
        // Ends "remember me" cookies too, so no browser stays signed in without a fresh sign-in.
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->signOutEverywhere();

        $this->recordIn($current, $user, fn () => $audit->log('two_factor.reset', $user, ['via' => 'two-factor:reset (server command)']));

        $this->components->info("Two-factor sign-in is off for {$email} and every sign-in was ended. "
            .($user->isPlatformUser() ? 'They must set it up again when they next sign in to the console.' : 'They can turn it on again under My account.'));

        return self::SUCCESS;
    }

    /** Writes the audit entry where the account lives: its school's log, or the platform's (no school). */
    private function recordIn(CurrentSchool $current, User $user, callable $log): void
    {
        if ($user->school) {
            $current->run($user->school, $log);

            return;
        }

        $previous = $current->get();
        $current->set(null);
        try {
            $log();
        } finally {
            $current->set($previous);
        }
    }
}
