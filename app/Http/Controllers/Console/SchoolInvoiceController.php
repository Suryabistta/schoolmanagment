<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolInvoice;
use App\Services\Documents\PdfRenderer;
use App\Services\Platform\SchoolBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Platform owner: invoices to a school for its plan. */
class SchoolInvoiceController extends Controller
{
    public function __construct(private SchoolBilling $billing) {}

    public function store(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'amount_rupees' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'due_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $invoice = $this->billing->create($school, $data, $request->user());

        return back()->with('success', __('Invoice :number created.', ['number' => $invoice->invoice_no]));
    }

    public function pay(Request $request, School $school, SchoolInvoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(SchoolInvoice::METHODS))],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $this->billing->markPaid($invoice, $data['payment_method'], $data['reference'] ?? null, Carbon::parse($data['paid_on']));

        return back()->with('success', __('Invoice :number marked paid.', ['number' => $invoice->invoice_no]));
    }

    public function void(School $school, SchoolInvoice $invoice): RedirectResponse
    {
        $this->billing->void($invoice);

        return back()->with('success', __('Invoice :number voided.', ['number' => $invoice->invoice_no]));
    }

    public function pdf(School $school, SchoolInvoice $invoice, PdfRenderer $pdf): Response
    {
        return $pdf->download('pdf.school-invoice', ['invoice' => $invoice, 'school' => $school], $invoice->invoice_no);
    }
}
