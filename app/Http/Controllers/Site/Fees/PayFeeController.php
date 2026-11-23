<?php

namespace App\Http\Controllers\Site\Fees;

use App\Http\Controllers\Controller;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Gateways\GatewayManager;
use App\Services\Fees\Gateways\VerificationResult;
use App\Services\Fees\PaymentService;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayFeeController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if ($studentId = session('fee_student_id')) {
            if (Student::whereKey($studentId)->exists()) {
                return redirect()->route('fees.pay.dues');
            }
            session()->forget('fee_student_id');
        }

        return view('site.fees.lookup');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'admission_no' => ['required', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'date_of_birth_bs' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $student = Student::where('admission_no', trim($data['admission_no']))->first();
        if (! $student) {
            throw ValidationException::withMessages([
                'admission_no' => __('No student found with this admission number in our records.'),
            ]);
        }

        $dob = filled($data['date_of_birth_bs'] ?? null)
            ? NepaliDate::toAd($data['date_of_birth_bs'])
            : (filled($data['date_of_birth'] ?? null) ? Carbon::parse($data['date_of_birth']) : null);

        $dobMatches = $dob && $student->date_of_birth && $student->date_of_birth->isSameDay($dob);
        $phoneMatches = false;

        if (filled($data['phone'] ?? null)) {
            $inputPhone = preg_replace('/\D+/', '', $data['phone']);
            $studentPhones = $student->guardians()->pluck('phone')
                ->map(fn ($p) => preg_replace('/\D+/', '', (string) $p))->all();
            $phoneMatches = in_array($inputPhone, $studentPhones, true);
        }

        if (! $dobMatches && ! $phoneMatches) {
            throw ValidationException::withMessages([
                'date_of_birth' => __('The date of birth or guardian phone number does not match school records.'),
            ]);
        }

        session(['fee_student_id' => $student->id]);

        return redirect()->route('fees.pay.dues');
    }

    /** Signed link from the mobile app (made for a signed-in parent): skip the lookup form. */
    public function fromApp(Student $student): RedirectResponse
    {
        session()->regenerate();
        session(['fee_student_id' => $student->id]);

        return redirect()->route('fees.pay.dues');
    }

    public function dues(PaymentService $payments, GatewayManager $gateways): View|RedirectResponse
    {
        $studentId = session('fee_student_id');
        if (! $studentId) {
            return redirect()->route('fees.pay.show');
        }

        $student = Student::with(['currentEnrollment.section.schoolClass', 'currentEnrollment.academicYear'])->find($studentId);
        if (! $student) {
            session()->forget('fee_student_id');

            return redirect()->route('fees.pay.show');
        }

        $dues = $payments->dues($student);

        return view('site.fees.dues', [
            'student' => $student,
            'dues' => $dues,
            'total' => $dues->sum('due'),
            'fines' => $dues->sum('pending_fine'),
            'gateways' => $gateways->available(),
        ]);
    }

    public function start(string $gateway, PaymentService $payments, GatewayManager $gateways, FeeSettings $settings): View|RedirectResponse
    {
        $studentId = session('fee_student_id');
        if (! $studentId) {
            return redirect()->route('fees.pay.show');
        }

        $student = Student::findOrFail($studentId);
        $driver = $gateways->driver($gateway);
        if (! $driver || ! $driver->isConfigured()) {
            return redirect()->route('fees.pay.dues')->with('error', __('Online payment is temporarily unavailable. Please pay at the school office or try again later.'));
        }

        $dues = $payments->dues($student, lock: true);
        $total = $dues->sum('due');
        if ($total <= 0) {
            return redirect()->route('fees.pay.dues')->with('info', __('No dues are currently outstanding.'));
        }

        $online = FeeOnlinePayment::create([
            'student_id' => $student->id,
            'gateway' => $gateway,
            'mode' => $settings->mode($gateway),
            'transaction_uuid' => (string) Str::uuid(),
            'amount' => $total,
            'fine' => $dues->sum('pending_fine'),
            'status' => 'pending',
        ]);

        $returnUrl = route('fees.pay.return', ['gateway' => $gateway]);
        $failureUrl = route('fees.pay.failed', ['gateway' => $gateway, 'ref' => $online->transaction_uuid]);
        $websiteUrl = url('/');

        $redirect = $driver->initiate($online, $returnUrl, $failureUrl, $websiteUrl);

        if ($redirect->method === 'POST') {
            return view('site.fees.gateway_redirect', ['redirect' => $redirect]);
        }

        return redirect()->away($redirect->url);
    }

    public function callback(string $gateway, Request $request, GatewayManager $gateways, PaymentService $payments): RedirectResponse
    {
        $driver = $gateways->driver($gateway);
        if (! $driver) {
            return redirect()->route('fees.pay.failed', ['gateway' => $gateway, 'error' => 'Unknown gateway']);
        }

        $online = $driver->findPayment($request);
        if (! $online) {
            return redirect()->route('fees.pay.failed', ['gateway' => $gateway, 'error' => 'Payment reference was not found.']);
        }

        $verification = $driver->verify($online);
        if ($verification->status === VerificationResult::COMPLETED) {
            $txn = $verification->transactionId ?? $online->transaction_uuid;
            $payments->settleOnline($online, $txn, $verification->raw);

            return redirect()->route('fees.pay.receipt', ['uuid' => $online->transaction_uuid])
                ->with('success', __('Fee payment confirmed successfully!'));
        }

        $online->forceFill(['status' => 'failed', 'response' => $verification->raw])->save();

        return redirect()->route('fees.pay.failed', [
            'gateway' => $gateway,
            'ref' => $online->transaction_uuid,
            'error' => $verification->error ?? 'Payment was not confirmed by the gateway.',
        ]);
    }

    public function failed(string $gateway, Request $request): View
    {
        return view('site.fees.failed', [
            'gateway' => $gateway,
            'error' => $request->query('error'),
            'ref' => $request->query('ref'),
        ]);
    }

    public function receipt(string $uuid): View
    {
        $online = FeeOnlinePayment::where('transaction_uuid', $uuid)->firstOrFail();
        $payment = FeePayment::where('fee_online_payment_id', $online->id)
            ->with(['student.currentEnrollment.section.schoolClass', 'allocations.invoice'])
            ->firstOrFail();

        return view('site.fees.receipt', [
            'online' => $online,
            'payment' => $payment,
            'student' => $payment->student,
        ]);
    }

    public function forget(): RedirectResponse
    {
        session()->forget('fee_student_id');

        return redirect()->route('fees.pay.show');
    }
}
