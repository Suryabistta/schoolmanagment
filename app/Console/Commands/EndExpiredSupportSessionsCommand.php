<?php

namespace App\Console\Commands;

use App\Services\Platform\SupportSession;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * A support session's time limit is otherwise only checked when its browser makes another request; this
 * ends the ones whose browser was closed: the "expired" end entry in the school's audit log, and the
 * session destroyed. Runs every five minutes from the scheduler (routes/console.php).
 */
#[Signature('support:end-expired')]
#[Description('End platform support sessions that are past their time limit, recording the end in the audit log')]
class EndExpiredSupportSessionsCommand extends Command
{
    public function handle(SupportSession $support): int
    {
        $ended = $support->endOverdue();

        $this->info("Support sessions ended: {$ended}.");

        return self::SUCCESS;
    }
}
