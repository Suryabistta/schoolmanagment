<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Fees\PaymentMethod;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\Student;
use App\Models\User;
use App\Services\Fees\CashDayClosedException;
use App\Services\Fees\ExcessNotConfirmedException;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\Mobile\PortalAccess;
use App\Support\NepaliDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Fee collection from the phone (accountants and school admins, "manage-fees"): the web counter's rules
 * (Admin\Fees\CollectController) for money taken today. Every receipt goes through PaymentService::record();
 * the app's request_id makes a retry after a dropped connection return the receipt already saved.
 */
class PortalFeeCollectController extends ApiController
{
    public function __construct(private PortalAccess $access, private PaymentService $payments, private FeeSettings $settings) {}

    /**
     * What the student owes if paid today (oldest first, late fines included), the advance held, receipts
     * still waiting for approval (money already handed in), the methods this collector may use, and
     * whether their cash for today has been handed over (then they cannot add cash).
     */
    public function show(Request $request, Student $student): JsonResponse
    {
        $user = $this->collector($request);
        $student->load('currentEnrollment.section.schoolClass');
        $dues = $this->payments->dues($student);
        $total = (int) $dues->sum('due');
        $fines = (int) $dues->sum('pending_fine');
        $advance = $this->payments->advance($student);
        $pending = FeePayment::where('student_id', $student->id)->valid()->where('approval', 'pending')->latest('id')->get();

        return response()->json(['data' => [
            'student' => $this->studentJson($student),
            'date' => today()->toDateString(),
            'date_bs' => NepaliDate::bs(today(), 'Y-m-d'),
            'total_due' => $total,
            'total_due_formatted' => Money::format($total),
            'fines' => $fines,
            'fines_formatted' => Money::format($fines),
            'advance' => $advance,
            'advance_formatted' => Money::format($advance),
            'dues' => $dues->map(fn (FeeInvoice $invoice) => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'period' => $invoice->periodLabel(),
                'due_on_bs' => $invoice->due_on ? NepaliDate::bs($invoice->due_on, 'Y-m-d') : null,
                'fine' => $invoice->pending_fine,
                'fine_formatted' => $invoice->pending_fine > 0 ? Money::format($invoice->pending_fine) : null,
                'due' => $invoice->due,
                'due_formatted' => Money::format($invoice->due),
                'is_overdue' => $invoice->due_on !== null && $invoice->due_on->lt(today()),
                'is_library_fine' => $invoice->isLibraryFine(),
            ])->values(),
            'pending' => $pending->map(fn (FeePayment $payment) => [
                'id' => $payment->id,
                'receipt_no' => $payment->receipt_no,
                'amount' => Money::format($payment->amount),
                'method' => $payment->method?->shortLabel(),
                'paid_bs' => $payment->bsDate(),
            ])->values(),
            'methods' => collect(array_keys(PaymentMethod::counterOptions()))
                ->map(fn (string $value) => $this->methodJson(PaymentMethod::from($value), $user))->values(),
            // Collectors other than school admins cannot add cash to a day already handed over (PaymentService::record).
            'cash_handed_over' => ! $user->isSchoolAdmin() && $this->payments->isHandedOver($user, today()),
            'can_waive_fine' => $user->can('administer-fees'),
        ]]);
    }

    /**
     * Record money received today, as the web counter does. 201 with the receipt; the same request_id again
     * (a retry) answers 200 with that same receipt, never a second one.
     */
    public function store(Request $request, Student $student): JsonResponse
    {
        $user = $this->collector($request);
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'amount' => ['required', 'string', 'max:20'],
            'tendered' => ['nullable', 'string', 'max:20'],
            'method' => ['required', Rule::in(array_keys(PaymentMethod::counterOptions()))],
            'reference' => ['nullable', 'string', 'max:100', 'required_unless:method,cash'],
            'waive_fine' => ['boolean'],
            'keep_advance' => ['boolean'],
        ], ['reference.required_unless' => __('Enter the voucher, cheque or QR transaction number.')]);

        $requestId = strtolower($data['request_id']);
        $saved = FeePayment::where('request_id', $requestId)->first();
        if ($saved) {
            return $this->replay($saved, $student, $user);
        }

        $amount = Money::parse($data['amount']);
        $tendered = filled($data['tendered'] ?? null) ? Money::parse($data['tendered']) : null;
        if (! $amount) {
            throw ValidationException::withMessages(['amount' => __('Enter the amount in rupees, e.g. 1500 or 1500.50.')]);
        }
        if (filled($data['tendered'] ?? null) && $tendered === null) {
            throw ValidationException::withMessages(['tendered' => __('Enter the cash received in rupees.')]);
        }
        $method = PaymentMethod::from($data['method']);
        $waive = $request->boolean('waive_fine') && $user->can('administer-fees');

        try {
            $payment = $this->payments->record(
                $student, $amount, $method, today(), $data['reference'] ?? null, $user, $method->isCash() ? $tendered : null, $waive,
                keepAdvance: $request->boolean('keep_advance'), requestId: $requestId,
            );
        } catch (UniqueConstraintViolationException) {
            // The same collection arrived twice at once: the first one saved the receipt.
            return $this->replay(FeePayment::where('request_id', $requestId)->firstOrFail(), $student, $user);
        } catch (CashDayClosedException $e) {
            throw ValidationException::withMessages(['method' => $e->getMessage()]);
        } catch (ExcessNotConfirmedException $e) {
            throw ValidationException::withMessages(['keep_advance' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return response()->json(['data' => $this->receipt($payment, $student)], 201);
    }

    /** An accountant or school admin of a school with fees on; 403 for everyone else. */
    private function collector(Request $request): User
    {
        $this->access->requireModule('fees');
        $user = $this->access->staff($request, ['accountant', 'admin']);
        abort_unless($user->can('manage-fees'), 403, 'Only accountants and admins can collect fees.');

        return $user;
    }

    /** The receipt a request_id already saved, if it was this collector's, for this student. */
    private function replay(FeePayment $payment, Student $student, User $user): JsonResponse
    {
        abort_unless((int) $payment->student_id === $student->id && (int) $payment->received_by === $user->id, 409, 'This request was already used for another receipt.');

        return response()->json(['data' => $this->receipt($payment, $student, replayed: true)]);
    }

    /** @return array{value: string, label: string, short_label: string, needs_reference: bool, needs_approval: bool} */
    private function methodJson(PaymentMethod $method, User $user): array
    {
        return [
            'value' => $method->value,
            'label' => $method->label(),
            'short_label' => $method->shortLabel(),
            'needs_reference' => ! $method->isCash(),
            // Recorded by an accountant, it counts only once a school admin approves it (fee settings).
            'needs_approval' => ! $user->isSchoolAdmin() && $this->settings->requiresApproval($method),
        ];
    }

    /** @return array{id: int, name: string, admission_no: ?string, class: ?string, roll_no: ?int} */
    private function studentJson(Student $student): array
    {
        $student->loadMissing('currentEnrollment.section.schoolClass');

        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'admission_no' => $student->admission_no,
            'class' => $student->currentEnrollment?->section?->label(),
            'roll_no' => $student->currentEnrollment?->roll_no,
        ];
    }

    /**
     * The receipt for the success screen, with a 30-minute signed PDF link (as PortalChildController::fees).
     *
     * @return array<string, mixed>
     */
    private function receipt(FeePayment $payment, Student $student, bool $replayed = false): array
    {
        return [
            'id' => $payment->id,
            'receipt_no' => $payment->receipt_no,
            'amount' => Money::format($payment->amount),
            'amount_paisa' => $payment->amount,
            'method' => $payment->method?->value,
            'method_label' => $payment->method?->label(),
            'reference' => $payment->reference,
            'approval' => $payment->approval,
            'is_pending' => $payment->isPending(),
            'paid_on' => $payment->paid_on?->toDateString(),
            'paid_bs' => $payment->bsDate(),
            'fine' => $payment->fine > 0 ? Money::format($payment->fine) : null,
            'tendered' => $payment->tendered ? Money::format($payment->tendered) : null,
            'change' => $payment->change() > 0 ? Money::format($payment->change()) : null,
            // Kept as the student's advance (for a receipt waiting for approval: once approved).
            'advance_kept' => $payment->hasExcess() ? Money::format($payment->unallocated) : null,
            'student' => $this->studentJson($student),
            'pdf_url' => URL::temporarySignedRoute('documents.receipt', now()->addMinutes(30), ['payment' => $payment->id]),
            'replayed' => $replayed,
        ];
    }
}
