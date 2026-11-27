<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Fees\FeeOnlinePayment;
use App\Models\Fees\FeePayment;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'method' => ['nullable', 'in:'.implode(',', array_column(PaymentMethod::cases(), 'value'))],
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

    public function show(Request $request, FeePayment $payment): View
    {
        $payment->load(['student.currentEnrollment.section.schoolClass', 'allocations.invoice', 'receiver', 'canceller']);

        return view('admin.fees.receipts.show', ['payment' => $payment, 'autoPrint' => $request->boolean('print')]);
    }

    public function cancel(Request $request, FeePayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $this->payments->cancel($payment, $data['reason'], $request->user());

        return back()->with('success', "Receipt {$payment->receipt_no} cancelled.");
    }

    public function approve(Request $request, FeePayment $payment): RedirectResponse
    {
        $this->payments->decide($payment, true, $request->user());
        $payment->refresh();

        if ($payment->hasExcess()) {
            return back()->with('info', "Bank deposit {$payment->receipt_no} approved. ".Money::format($payment->unallocated).' is more than the current dues and was not applied to any invoice: refund it or hold it as an advance.');
        }

        return back()->with('success', "Bank deposit {$payment->receipt_no} approved.");
    }

    public function reject(Request $request, FeePayment $payment): RedirectResponse
    {
        $this->payments->decide($payment, false, $request->user());

        return back()->with('success', "Bank deposit {$payment->receipt_no} rejected.");
    }
}
