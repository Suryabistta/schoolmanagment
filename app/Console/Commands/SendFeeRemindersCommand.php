<?php

namespace App\Console\Commands;

use App\Models\Fees\FeeInvoice;
use App\Models\School;
use App\Services\Fees\Money;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Services\Sms\SmsService;
use App\Support\NepaliDate;
use App\Tenancy\CurrentSchool;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Daily fee reminders to parents, for every school that uses fees:
 * - 3 days before an invoice is due, and 7 days after it became overdue (unpaid only)
 * - by push to the child's private topic (free), and by SMS if the school switched SMS reminders on
 * Each invoice is reminded at most once per stage, even if the job runs twice.
 */
class SendFeeRemindersCommand extends Command
{
    public const DAYS_BEFORE = 3;

    public const DAYS_AFTER = 7;

    protected $signature = 'fees:send-reminders';

    protected $description = 'Send fee-due reminders to parents (push and SMS)';

    public function handle(ModuleManager $modules, CurrentSchool $current, FcmClient $fcm): int
    {
        $total = 0;
        School::all()->filter->isAccessible()->each(function (School $school) use ($modules, $current, $fcm, &$total) {
            if (! $modules->enabled('fees', $school)) {
                return;
            }
            $current->run($school, function () use ($modules, $school, $fcm, &$total) {
                $push = $modules->enabled('push', $school) && $fcm->isConfigured();
                $sms = $modules->enabled('messaging', $school) && setting('sms_fee_due_enabled', '0') === '1';
                if (! $push && ! $sms) {
                    return;
                }
                $invoices = FeeInvoice::outstanding()->with('student')
                    ->where(fn ($q) => $q->whereDate('due_on', today()->addDays(self::DAYS_BEFORE))->orWhereDate('due_on', today()->subDays(self::DAYS_AFTER)))
                    ->get();
                foreach ($invoices as $invoice) {
                    if (! $invoice->student || ! Cache::add("fee-reminder:{$invoice->id}:{$invoice->due_on->toDateString()}:".($invoice->due_on->isFuture() ? 'before' : 'after'), true, now()->addDays(2))) {
                        continue;
                    }
                    $this->remind($invoice, $push, $sms, $fcm);
                    $total++;
                }
            });
        });

        $this->info("Fee reminders sent: {$total}.");

        return self::SUCCESS;
    }

    private function remind(FeeInvoice $invoice, bool $push, bool $sms, FcmClient $fcm): void
    {
        $student = $invoice->student;
        $amount = Money::format($invoice->balance());
        $due = NepaliDate::bs($invoice->due_on, 'Y-m-d');
        $overdue = $invoice->due_on->isPast();
        try {
            if ($push) {
                $fcm->sendToTopic(
                    PushService::studentTopic($student),
                    $overdue ? "Fee overdue for {$student->first_name}" : "Fee due soon for {$student->first_name}",
                    $overdue ? "{$amount} ({$invoice->periodLabel()}) was due on {$due} BS." : "{$amount} ({$invoice->periodLabel()}) is due on {$due} BS.",
                    ['type' => 'fees', 'student' => (string) $student->id],
                );
            }
            if ($sms) {
                app(SmsService::class)->sendFeeDueReminder($invoice);
            }
        } catch (Throwable $e) {
            Log::warning('Fee reminder failed', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);
        }
    }
}
