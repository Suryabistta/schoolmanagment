<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Fees\CashDayClosedException;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Counter collection, the everyday flow: find a student (name, admission no or class),
 * see their dues, take the money, print the receipt.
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

        return view('admin.fees.collect.show', [
            'student' => $student,
            'dues' => $dues,
            'total' => $dues->sum('due'),
            'fines' => $dues->sum('pending_fine'),
            'receipts' => FeePayment::where('student_id', $student->id)->latest('id')->limit(10)->get(),
            // Money already handed in but not yet counted: check before taking it a second time.
            'pendingDeposits' => FeePayment::where('student_id', $student->id)->valid()->where('approval', 'pending')->get(),
            'methods' => PaymentMethod::counterOptions(),
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'tendered' => ['nullable', 'string', 'max:20'],
            'method' => ['required', 'in:'.implode(',', array_keys(PaymentMethod::counterOptions()))],
            'reference' => ['nullable', 'string', 'max:100', 'required_unless:method,cash'],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'paid_on_bs' => ['nullable', 'string', 'max:10'],
            'waive_fine' => ['boolean'],
        ], ['reference.required_unless' => 'Enter the voucher or cheque number.']);

        $amount = Money::parse($data['amount']);
        $tendered = filled($data['tendered'] ?? null) ? Money::parse($data['tendered']) : null;
        if (! $amount) {
            throw ValidationException::withMessages(['amount' => 'Enter the amount in rupees, e.g. 1500 or 1500.50.']);
        }
        if (filled($data['tendered'] ?? null) && $tendered === null) {
            throw ValidationException::withMessages(['tendered' => 'Enter the cash received in rupees.']);
        }
        $paidOn = filled($data['paid_on_bs'] ?? null) ? NepaliDate::toAd($data['paid_on_bs']) : Carbon::parse($data['paid_on'] ?? today());
        if (! $paidOn || $paidOn->gt(today())) {
            throw ValidationException::withMessages(['paid_on' => 'Enter a valid date, not in the future.']);
        }
        $waive = $request->boolean('waive_fine') && $request->user()->can('administer-fees');

        try {
            $payment = $this->payments->record($student, $amount, PaymentMethod::from($data['method']), $paidOn, $data['reference'] ?? null, $request->user(), $tendered, $waive);
        } catch (CashDayClosedException $e) {
            throw ValidationException::withMessages(['paid_on' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $message = $payment->isPending()
            ? "Receipt {$payment->receipt_no} saved. It counts once an admin approves the bank deposit."
            : "Receipt {$payment->receipt_no} saved.".($payment->change() ? ' Change to return: '.Money::format($payment->change()).'.' : '');

        return redirect()->route('admin.fees.receipts.show', [$payment, 'print' => 1])->with('success', $message);
    }
}
