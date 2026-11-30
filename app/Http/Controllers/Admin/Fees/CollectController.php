<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\CashDayClosedException;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Counter collection, the everyday flow: find a student (name, admission no or class),
 * see their dues and advance, take the money, print the receipt.
 */
class CollectController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $classId = $request->integer('class') ?: null;
        $year = AcademicYear::current()->first();
        $students = collect();
        $dues = collect();

        if ($q !== '' || $classId) {
            $students = Student::query()
                ->when($q !== '', fn ($query) => $query->search($q))
                ->when($classId && $year, fn ($query) => $query->whereHas('enrollments', fn ($e) => $e->inYear($year)->where('school_class_id', $classId)))
                ->with('currentEnrollment.section.schoolClass')
                ->orderBy('first_name')->orderBy('last_name')->limit(50)->get();
            $dues = FeeInvoice::whereIn('student_id', $students->modelKeys())->outstanding()
                ->selectRaw('student_id, sum(amount + fine - paid) as due')->groupBy('student_id')->pluck('due', 'student_id');
        }

        $mine = FeePayment::counted()->where('received_by', $request->user()->id)->whereDate('paid_on', today());

        return view('admin.fees.collect.index', [
            'q' => $q, 'classId' => $classId, 'students' => $students, 'dues' => $dues,
            'classes' => SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
            'todayCash' => (clone $mine)->where('method', PaymentMethod::Cash->value)->sum('amount'),
            'todayCount' => $mine->count(),
            'pendingApprovals' => FeePayment::where('status', 'valid')->where('approval', 'pending')->count(),
        ]);
    }

    public function show(Request $request, Student $student): View
    {
        $student->load('currentEnrollment.section.schoolClass');
        $dues = $this->payments->dues($student);
        [$bsYear, $bsMonth] = BsCalendar::parts(today()) ?? [null, null];

        return view('admin.fees.collect.show', [
            'student' => $student,
            'dues' => $dues,
            'total' => $dues->sum('due'),
            'fines' => $dues->sum('pending_fine'),
            'advance' => $this->payments->advance($student),
            'advanceEntries' => FeeCreditEntry::with(['payment', 'invoice', 'creator'])->where('student_id', $student->id)->latest('id')->limit(15)->get(),
            'receipts' => FeePayment::where('student_id', $student->id)->latest('id')->limit(10)->get(),
            // Money already handed in but not yet counted: check before taking it a second time.
            'pendingDeposits' => FeePayment::where('student_id', $student->id)->valid()->where('approval', 'pending')->get(),
            'methods' => PaymentMethod::counterOptions(),
            'refundMethods' => PaymentMethod::refundOptions(),
            'heads' => FeeHead::ordered()->where('is_active', true)->pluck('name', 'id')->all(),
            'months' => BsCalendar::MONTHS,
            'bsYear' => $bsYear, 'bsMonth' => $bsMonth,
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'tendered' => ['nullable', 'string', 'max:20'],
            'method' => ['required', Rule::in(array_keys(PaymentMethod::counterOptions()))],
            'reference' => ['nullable', 'string', 'max:100', 'required_unless:method,cash'],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'paid_on_bs' => ['nullable', 'string', 'max:10'],
            'waive_fine' => ['boolean'],
            'keep_advance' => ['boolean'],
        ], ['reference.required_unless' => __('Enter the voucher, cheque or QR transaction number.')]);

        $amount = Money::parse($data['amount']);
        $tendered = filled($data['tendered'] ?? null) ? Money::parse($data['tendered']) : null;
        if (! $amount) {
            throw ValidationException::withMessages(['amount' => __('Enter the amount in rupees, e.g. 1500 or 1500.50.')]);
        }
        if (filled($data['tendered'] ?? null) && $tendered === null) {
            throw ValidationException::withMessages(['tendered' => __('Enter the cash received in rupees.')]);
        }
        $paidOn = filled($data['paid_on_bs'] ?? null) ? NepaliDate::toAd($data['paid_on_bs']) : Carbon::parse($data['paid_on'] ?? today());
        if (! $paidOn || $paidOn->gt(today())) {
            throw ValidationException::withMessages(['paid_on' => __('Enter a valid date, not in the future.')]);
        }
        $waive = $request->boolean('waive_fine') && $request->user()->can('administer-fees');
        $method = PaymentMethod::from($data['method']);

        try {
            $payment = $this->payments->record($student, $amount, $method, $paidOn, $data['reference'] ?? null, $request->user(), $method->isCash() ? $tendered : null, $waive, keepAdvance: $request->boolean('keep_advance'));
        } catch (CashDayClosedException $e) {
            throw ValidationException::withMessages(['paid_on' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $message = $payment->isPending()
            ? __('Receipt :number saved. It waits for a school admin\'s approval and counts once approved.', ['number' => $payment->receipt_no])
            : __('Receipt :number saved.', ['number' => $payment->receipt_no])
                .($payment->hasExcess() ? ' '.__(':amount kept as advance.', ['amount' => Money::format($payment->unallocated)]) : '')
                .($payment->change() ? ' '.__('Change to return: :amount.', ['amount' => Money::format($payment->change())]) : '');

        return redirect()->route('admin.fees.receipts.print', [$payment, 'autoprint' => 1])->with('success', $message);
    }

    /** Pay the student's dues from the advance they hold (oldest dues first). */
    public function applyAdvance(Request $request, Student $student): RedirectResponse
    {
        $applied = $this->payments->applyAdvance($student, $request->user());

        return back()->with($applied > 0 ? 'success' : 'info', $applied > 0
            ? __(':amount of the advance applied to the dues.', ['amount' => Money::format($applied)])
            : __('Nothing to apply: no advance held or no dues outstanding.'));
    }

    /** Give advance back to the payer. School admins only. */
    public function refund(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'refund_amount' => ['required', 'string', 'max:20'],
            'refund_method' => ['required', Rule::in(array_keys(PaymentMethod::refundOptions()))],
            'refund_reference' => ['nullable', 'string', 'max:100', 'required_unless:refund_method,cash'],
            'refund_note' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'refund_reference.required_unless' => __('Enter the cheque, transfer or wallet transaction number.'),
            'refund_note.required' => __('Say why the advance is refunded.'),
        ]);

        $amount = Money::parse($data['refund_amount']);
        if (! $amount) {
            throw ValidationException::withMessages(['refund_amount' => __('Enter the amount in rupees.')]);
        }

        try {
            $this->payments->refundAdvance($student, $amount, PaymentMethod::from($data['refund_method']), $data['refund_reference'] ?? null, $data['refund_note'], $request->user());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['refund_amount' => $e->getMessage()]);
        }

        return back()->with('success', __('Refund of :amount recorded.', ['amount' => Money::format($amount)]));
    }
}
