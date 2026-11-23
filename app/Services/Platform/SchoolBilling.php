<?php

namespace App\Services\Platform;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Billing schools for their plan. Invoice numbers: SUB-{BS year}-{0001}. Recording a payment
 * re-activates a school on trial, or one suspended because its trial ran out.
 */
class SchoolBilling
{
    public const TRIAL_GRACE_DAYS = 7;

    public function __construct(private AuditLogger $audit) {}

    /** Suggested next invoice for the school's plan (period follows the last invoice, or starts today). */
    public function suggestion(School $school): array
    {
        $plan = $school->plan;
        $last = SchoolInvoice::where('school_id', $school->id)->where('status', '!=', 'void')->latest('period_end')->first();
        $start = $last ? $last->period_end->copy()->addDay() : today();
        $end = ($plan?->billing_cycle === 'monthly' ? $start->copy()->addMonthNoOverflow() : $start->copy()->addYear())->subDay();

        return [
            'description' => ($plan?->name ?? 'School plan').' subscription',
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'amount_rupees' => $plan?->price_npr ?? 0,
            'due_on' => today()->addDays(15)->toDateString(),
        ];
    }

    public function create(School $school, array $data, User $by): SchoolInvoice
    {
        return DB::transaction(function () use ($school, $data, $by) {
            $bsYear = BsCalendar::parts(today())[0] ?? (int) date('Y');
            $count = SchoolInvoice::where('invoice_no', 'like', "SUB-{$bsYear}-%")->lockForUpdate()->count();
            $invoice = SchoolInvoice::create([
                'school_id' => $school->id,
                'plan_id' => $school->plan_id,
                'invoice_no' => sprintf('SUB-%d-%04d', $bsYear, $count + 1),
                'description' => $data['description'],
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'amount' => (int) round(((float) $data['amount_rupees']) * 100),
                'status' => 'unpaid',
                'issued_on' => today(),
                'due_on' => $data['due_on'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $by->id,
            ]);
            $this->audit->log('platform.invoice_created', $invoice, ['school' => $school->subdomain]);

            return $invoice;
        });
    }

    public function markPaid(SchoolInvoice $invoice, string $method, ?string $reference, Carbon $paidOn): void
    {
        abort_unless($invoice->status === 'unpaid', 422, 'Only unpaid invoices can be marked paid.');
        DB::transaction(function () use ($invoice, $method, $reference, $paidOn) {
            $invoice->update(['status' => 'paid', 'payment_method' => $method, 'reference' => $reference, 'paid_on' => $paidOn]);
            $school = $invoice->school;
            // A paying school is a customer: end the trial, lift a trial/billing suspension.
            if ($school->status === SchoolStatus::Trial || ($school->status === SchoolStatus::Suspended && $school->suspension_reason === 'trial_expired')) {
                $school->update(['status' => SchoolStatus::Active, 'suspension_reason' => null]);
            }
        });
        $this->audit->log('platform.invoice_paid', $invoice, ['method' => $method]);
    }

    public function void(SchoolInvoice $invoice): void
    {
        abort_unless($invoice->status === 'unpaid', 422, 'Only unpaid invoices can be voided.');
        $invoice->update(['status' => 'void']);
        $this->audit->log('platform.invoice_voided', $invoice);
    }

    /** Days of trial left (negative once over), or null when not on a dated trial. */
    public static function trialDaysLeft(School $school): ?int
    {
        if ($school->status !== SchoolStatus::Trial || ! $school->trial_ends_at) {
            return null;
        }

        return (int) today()->diffInDays($school->trial_ends_at, false);
    }

    /** True once the trial and its grace period are both over. */
    public static function trialLapsed(School $school): bool
    {
        $left = self::trialDaysLeft($school);

        return $left !== null && $left < -self::TRIAL_GRACE_DAYS;
    }
}
