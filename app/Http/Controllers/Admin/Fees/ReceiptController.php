<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Enums\Fees\ReceiptPaper;
use App\Http\Controllers\Controller;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ReceiptController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'state' => ['nullable', 'in:valid,cancelled,pending'],
        ]);

        $receipts = FeePayment::with(['student', 'receiver'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('receipt_no', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereHas('student', fn ($s) => $s->search($term))))
            ->when($filters['method'] ?? null, fn ($q, $m) => $q->where('method', $m))
            ->when(($filters['state'] ?? null) === 'pending', fn ($q) => $q->where('status', 'valid')->where('approval', 'pending'))
            ->when(in_array($filters['state'] ?? null, ['valid', 'cancelled'], true), fn ($q) => $q->where('status', $filters['state']))
            ->latest('id')->paginate(30)->withQueryString();

        // Online payments with no receipt that need a person: amount mismatches, and ones unconfirmed after a day.
        $onlineToCheck = FeeOnlinePayment::with('student')
            ->where(fn ($q) => $q->where(fn ($review) => $review->where('status', 'review')->where('created_at', '>=', now()->subDays(90)))
                ->orWhere(fn ($stuck) => $stuck->where('status', 'pending')->where('created_at', '<', now()->subDay())))
            ->latest('id')->limit(50)->get();

        return view('admin.fees.receipts.index', ['receipts' => $receipts, 'filters' => $filters, 'onlineToCheck' => $onlineToCheck]);
    }

    public function show(Request $request, FeePayment $payment, FeeSettings $settings): View
    {
        $payment->load(['student.currentEnrollment.section.schoolClass', 'allocations.invoice', 'receiver', 'canceller', 'creditEntries.invoice']);

        return view('admin.fees.receipts.show', [
            'payment' => $payment,
            'advanceBalance' => FeeCreditEntry::balanceFor($payment->student_id),
            'paper' => $settings->receiptPaperFor($request->user()),
            'papers' => ReceiptPaper::options(),
        ]);
    }

    /** The receipt alone on paper (A5, A4 with office and student copies, or 80 mm thermal), without the admin layout. */
    public function print(Request $request, FeePayment $payment, FeeSettings $settings): View
    {
        $payment->load(['student.currentEnrollment.section.schoolClass', 'allocations.invoice.items', 'receiver', 'canceller']);
        $paper = ReceiptPaper::tryFrom((string) $request->query('paper')) ?? $settings->receiptPaperFor($request->user());

        return view('admin.fees.receipts.print', [
            'payment' => $payment,
            'paper' => $paper,
            'papers' => ReceiptPaper::options(),
            'copies' => $paper === ReceiptPaper::A4 ? ['Office copy', 'Student copy'] : [null],
            'advanceBalance' => FeeCreditEntry::balanceFor($payment->student_id),
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }

    /**
     * Remember the paper chosen on the print page for this collector's own printer. The school's default is
     * changed only in fee settings (school admins, audited).
     */
    public function paper(Request $request, FeePayment $payment, FeeSettings $settings): RedirectResponse
    {
        $data = $request->validate(['paper' => ['required', Rule::enum(ReceiptPaper::class)]]);
        $settings->rememberReceiptPaper($request->user(), ReceiptPaper::from($data['paper']));

        return redirect()->route('admin.fees.receipts.print', [$payment, 'paper' => $data['paper']]);
    }

    public function cancel(Request $request, FeePayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        try {
            $this->payments->cancel($payment, $data['reason'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Receipt :number cancelled.', ['number' => $payment->receipt_no]));
    }

    public function approve(Request $request, FeePayment $payment): RedirectResponse
    {
        $this->payments->decide($payment, true, $request->user());
        $payment->refresh();

        if ($payment->hasExcess()) {
            return back()->with('info', __(':method :number approved. :amount is more than the current dues and was kept as the student\'s advance: it pays their next invoices, or can be refunded from the collect page.', [
                'method' => $payment->method->shortLabel(), 'number' => $payment->receipt_no, 'amount' => Money::format($payment->unallocated),
            ]));
        }

        return back()->with('success', __(':method :number approved.', ['method' => $payment->method->shortLabel(), 'number' => $payment->receipt_no]));
    }

    public function reject(Request $request, FeePayment $payment): RedirectResponse
    {
        $this->payments->decide($payment, false, $request->user());

        return back()->with('success', __(':method :number rejected.', ['method' => $payment->method->shortLabel(), 'number' => $payment->receipt_no]));
    }
}
