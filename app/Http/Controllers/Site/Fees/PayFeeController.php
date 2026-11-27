<?php

namespace App\Http\Controllers\Site\Fees;

use App\Http\Controllers\Controller;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Rules\NepalPhone;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Gateways\GatewayException;
use App\Services\Fees\Gateways\GatewayManager;
use App\Services\Fees\Gateways\PaymentGateway;
use App\Services\Fees\Money;
use App\Services\Fees\OnlinePaymentVerifier;
use App\Services\Fees\PaymentService;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Public "pay your fee" pages (docs/08-FEES.md). A payer proves who they are with admission no + date of
 * birth or guardian phone; the looked-up student stays in the session while it is used (30 minutes idle).
 * The payer may pay everything, the oldest months they tick, or an amount from a minimum up to the dues;
 * the amount is always worked out here from the current dues and paid oldest first.
 */
class PayFeeController extends Controller
{
    /** Failed look-ups allowed per admission number from one IP before that IP is locked out of it for an hour. */
    public const MAX_FAILED_LOOKUPS = 10;

    /**
     * Failed look-ups allowed per admission number from all IPs together before it is locked for an hour. Much
     * higher than the per-IP limit, so a stranger cannot lock a family out with a few wrong tries, while guessing
     * a date of birth from many IPs stays slow.
     */
    public const MAX_FAILED_LOOKUPS_ALL_IPS = 60;

    public const LOOKUP_LOCK_SECONDS = 3600;

    public const IDLE_MINUTES = 30;

    /** Messages for the failure page; the gateway's own text is never echoed from the URL. */
    private const FAILURE_REASONS = [
        'not_found' => 'We could not find this payment. If money was deducted, please contact the school office with your reference.',
        'not_completed' => 'The payment was not completed or was cancelled.',
    ];

    public function show(Request $request, GatewayManager $gateways, FeeSettings $settings): View|RedirectResponse
    {
        // The dues page checks the student and the idle time, and comes back here if either is gone.
        if ($request->session()->has('fee_student_id')) {
            return redirect()->route('fees.pay.dues');
        }

        return view('site.fees.lookup', ['testGateways' => $this->testModeLabels($gateways, $settings)]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'admission_no' => ['required', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'date_of_birth_bs' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        // Failures are counted per school and admission number (whether or not the number exists): from this IP,
        // and from all IPs together with a much higher limit. The per-IP route limit (fee-lookup) also applies.
        $studentKey = 'fee-lookup-student|'.current_school()->id.'|'.Str::upper((string) preg_replace('/\s+/', '', $data['admission_no']));
        $studentAndIpKey = $studentKey.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($studentAndIpKey, self::MAX_FAILED_LOOKUPS) || RateLimiter::tooManyAttempts($studentKey, self::MAX_FAILED_LOOKUPS_ALL_IPS)) {
            throw ValidationException::withMessages([
                'admission_no' => __('Too many attempts. Please try again later or contact the school office.'),
            ]);
        }

        $student = Student::where('admission_no', trim($data['admission_no']))->first();
        if (! $student || ! $this->identityMatches($student, $data)) {
            RateLimiter::hit($studentAndIpKey, self::LOOKUP_LOCK_SECONDS);
            RateLimiter::hit($studentKey, self::LOOKUP_LOCK_SECONDS);

            // One message for every failure, so the form does not reveal which admission numbers exist.
            throw ValidationException::withMessages([
                'admission_no' => __('We could not find a student with these details. Check the admission number and the date of birth or guardian phone.'),
            ]);
        }

        // The all-IPs count is not reset by one success: it is the ceiling for guessing from many IPs.
        RateLimiter::clear($studentAndIpKey);
        $request->session()->regenerate();
        $this->rememberStudent($request, $student);

        return redirect()->route('fees.pay.dues');
    }

    /** Signed link from the mobile app (made for a signed-in parent): skip the lookup form. */
    public function fromApp(Request $request, Student $student): RedirectResponse
    {
        $request->session()->regenerate();
        $this->rememberStudent($request, $student);

        return redirect()->route('fees.pay.dues');
    }

    public function dues(Request $request, PaymentService $payments, GatewayManager $gateways, FeeSettings $settings): View|RedirectResponse
    {
        $studentId = $this->lookedUpStudentId($request);
        if (! $studentId) {
            return redirect()->route('fees.pay.show');
        }

        $student = Student::with(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear'])->find($studentId);
        if (! $student) {
            $this->forgetStudent($request);

            return redirect()->route('fees.pay.show');
        }

        $dues = $payments->dues($student);

        return view('site.fees.dues', [
            'student' => $student,
            'dues' => $dues,
            'total' => $dues->sum('due'),
            'fines' => $dues->sum('pending_fine'),
            'minimum' => $this->minimumPayment($dues, $settings),
            'gateways' => $gateways->available(),
            'testGateways' => $this->testModeLabels($gateways, $settings),
        ]);
    }

    public function start(Request $request, string $gateway, PaymentService $payments, GatewayManager $gateways, FeeSettings $settings): View|RedirectResponse
    {
        $studentId = $this->lookedUpStudentId($request);
        if (! $studentId) {
            return redirect()->route('fees.pay.show');
        }

        $student = Student::findOrFail($studentId);
        // Not configured, switched off, or in sandbox mode on the live site: pay at the office instead.
        $driver = $gateways->usable($gateway);
        if (! $driver) {
            return redirect()->route('fees.pay.dues')->with('error', __('Online payment is temporarily unavailable. Please pay at the school office or try again later.'));
        }

        $dues = $payments->dues($student, lock: true);
        if ($dues->sum('due') <= 0) {
            return redirect()->route('fees.pay.dues')->with('info', __('No dues are currently outstanding.'));
        }

        $amount = $this->chosenAmount($request, $dues, $settings);
        [$plan] = $payments->plan($dues, $amount);

        $online = FeeOnlinePayment::create([
            'student_id' => $student->id,
            'gateway' => $gateway,
            'mode' => $settings->mode($gateway),
            'transaction_uuid' => (string) Str::uuid(),
            'amount' => $amount,
            'fine' => array_sum(array_column($plan, 'fine')),
            'status' => 'pending',
        ]);

        $returnUrl = route('fees.pay.return', ['gateway' => $gateway]);
        $failureUrl = route('fees.pay.failed', ['gateway' => $gateway, 'ref' => $online->transaction_uuid]);
        $websiteUrl = url('/');

        try {
            $redirect = $driver->initiate($online, $returnUrl, $failureUrl, $websiteUrl);
        } catch (GatewayException $e) {
            $online->forceFill(['status' => 'failed', 'status_note' => $e->getMessage(), 'checked_at' => now()])->save();

            return redirect()->route('fees.pay.dues')->with('error', __('Online payment is temporarily unavailable. Please pay at the school office or try again later.'));
        }

        if ($redirect->method === 'POST') {
            return view('site.fees.gateway_redirect', ['redirect' => $redirect, 'testMode' => $online->isTest()]);
        }

        return redirect()->away($redirect->url);
    }

    /** The payer's browser coming back from the gateway. The gateway is asked server to server what happened. */
    public function callback(string $gateway, Request $request, GatewayManager $gateways, OnlinePaymentVerifier $verifier): RedirectResponse
    {
        $online = $gateways->driver($gateway)?->findPayment($request);
        if (! $online) {
            return redirect()->route('fees.pay.failed', ['gateway' => $gateway, 'reason' => 'not_found']);
        }

        return match ($verifier->check($online)) {
            'completed' => redirect()->route('fees.pay.receipt', ['uuid' => $online->transaction_uuid])
                ->with('success', __('Fee payment confirmed successfully!')),
            'failed' => redirect()->route('fees.pay.failed', ['gateway' => $gateway, 'ref' => $online->transaction_uuid, 'reason' => 'not_completed']),
            default => redirect()->route('fees.pay.status', ['uuid' => $online->transaction_uuid]),
        };
    }

    /** "We're confirming your payment": shown while the gateway has not given a final answer (or an admin must check it). */
    public function status(string $uuid, OnlinePaymentVerifier $verifier): View|RedirectResponse
    {
        $online = FeeOnlinePayment::where('transaction_uuid', $uuid)->firstOrFail();
        if ($online->status === 'pending' && (! $online->checked_at || $online->checked_at->lt(now()->subMinute()))) {
            $verifier->check($online);
            $online->refresh();
        }

        return match ($online->status) {
            'completed' => redirect()->route('fees.pay.receipt', ['uuid' => $uuid]),
            'failed' => redirect()->route('fees.pay.failed', ['gateway' => $online->gateway, 'ref' => $uuid, 'reason' => 'not_completed']),
            default => view('site.fees.confirming', ['online' => $online]),
        };
    }

    public function failed(string $gateway, Request $request): View
    {
        $reason = (string) $request->query('reason');

        return view('site.fees.failed', [
            'gateway' => $gateway,
            'error' => self::FAILURE_REASONS[$reason] ?? null,
            'ref' => Str::isUuid((string) $request->query('ref')) ? $request->query('ref') : null,
        ]);
    }

    public function receipt(string $uuid): View|RedirectResponse
    {
        $online = FeeOnlinePayment::where('transaction_uuid', $uuid)->firstOrFail();
        if ($online->status !== 'completed') {
            return redirect()->route('fees.pay.status', ['uuid' => $uuid]);
        }
        $payment = FeePayment::where('fee_online_payment_id', $online->id)
            ->with(['student.currentEnrollment.section.schoolClass', 'allocations.invoice'])
            ->firstOrFail();

        return view('site.fees.receipt', [
            'online' => $online,
            'payment' => $payment,
            'student' => $payment->student,
        ]);
    }

    public function forget(Request $request): RedirectResponse
    {
        $this->forgetStudent($request);

        return redirect()->route('fees.pay.show');
    }

    /**
     * The amount to pay, from the payer's choice checked against the dues as they are now: everything
     * (the default), the oldest months ticked (they must start from the oldest, as money pays the oldest
     * dues first), or an amount from the minimum up to the dues. The page never sends amounts per invoice.
     *
     * @param  Collection<int, FeeInvoice>  $dues
     */
    private function chosenAmount(Request $request, Collection $dues, FeeSettings $settings): int
    {
        $data = $request->validate([
            'pay' => ['nullable', 'in:all,months,amount'],
            'invoices' => ['nullable', 'array', 'max:60'],
            'invoices.*' => ['integer'],
            'amount' => ['nullable', 'string', 'max:20'],
        ]);
        $total = (int) $dues->sum('due');

        if (($data['pay'] ?? 'all') === 'months') {
            $chosen = collect($data['invoices'] ?? [])->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $oldest = $dues->take($chosen->count());
            if ($chosen->isEmpty() || $chosen->all() !== $oldest->pluck('id')->sort()->values()->all()) {
                throw ValidationException::withMessages(['invoices' => __('Choose the months to pay starting from the oldest: fees are always paid oldest first.')]);
            }

            return (int) $oldest->sum('due');
        }

        if (($data['pay'] ?? 'all') === 'amount') {
            $minimum = $this->minimumPayment($dues, $settings);
            $amount = Money::parse($data['amount'] ?? '');
            if ($amount === null || $amount < $minimum || $amount > $total) {
                throw ValidationException::withMessages(['amount' => __('Enter an amount from :min to :max.', ['min' => Money::format($minimum), 'max' => Money::format($total)])]);
            }

            return $amount;
        }

        return $total;
    }

    /**
     * Least that can be paid online now: the school's minimum if it set one, otherwise the oldest month's due;
     * never more than the dues.
     *
     * @param  Collection<int, FeeInvoice>  $dues
     */
    private function minimumPayment(Collection $dues, FeeSettings $settings): int
    {
        $total = (int) $dues->sum('due');
        $minimum = $settings->onlineMinimum() ?: (int) ($dues->first()?->due ?? 0);

        return min($minimum, $total);
    }

    /** @param  array{date_of_birth?: ?string, date_of_birth_bs?: ?string, phone?: ?string}  $data */
    private function identityMatches(Student $student, array $data): bool
    {
        $dob = filled($data['date_of_birth_bs'] ?? null)
            ? NepaliDate::toAd($data['date_of_birth_bs'])
            : (filled($data['date_of_birth'] ?? null) ? Carbon::parse($data['date_of_birth']) : null);

        if ($dob && $student->date_of_birth && $student->date_of_birth->isSameDay($dob)) {
            return true;
        }

        $phone = filled($data['phone'] ?? null) ? NepalPhone::normalize($data['phone']) : null;
        if (! $phone) {
            return false;
        }

        return $student->guardians()->pluck('phone')
            ->map(fn ($stored) => NepalPhone::normalize((string) $stored))
            ->contains($phone);
    }

    private function rememberStudent(Request $request, Student $student): void
    {
        $request->session()->put(['fee_student_id' => $student->id, 'fee_student_seen_at' => now()->timestamp]);
    }

    private function forgetStudent(Request $request): void
    {
        $request->session()->forget(['fee_student_id', 'fee_student_seen_at']);
    }

    /** The student looked up in this session, if it was used in the last 30 minutes (each use extends it). */
    private function lookedUpStudentId(Request $request): ?int
    {
        $studentId = $request->session()->get('fee_student_id');
        if (! $studentId) {
            return null;
        }

        if (now()->timestamp - (int) $request->session()->get('fee_student_seen_at', 0) > self::IDLE_MINUTES * 60) {
            $this->forgetStudent($request);
            $request->session()->flash('info', __('For your security, please look up the student again.'));

            return null;
        }

        $request->session()->put('fee_student_seen_at', now()->timestamp);

        return (int) $studentId;
    }

    /** @return list<string> labels of the gateways offered here that are in sandbox (test) mode */
    private function testModeLabels(GatewayManager $gateways, FeeSettings $settings): array
    {
        return collect($gateways->available())
            ->filter(fn (PaymentGateway $gateway, string $key) => $settings->isTestMode($key))
            ->map(fn (PaymentGateway $gateway) => $gateway->label())
            ->values()->all();
    }
}
