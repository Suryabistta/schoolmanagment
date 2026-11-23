<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolInvoice;
use App\Services\Documents\PdfRenderer;
use App\Services\Platform\SchoolBilling;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** School admins: their plan, trial and invoices from the platform (read-only). */
class SubscriptionController extends Controller
{
    public function index(): View
    {
        $school = current_school()->loadMissing('plan');

        return view('admin.subscription', [
            'school' => $school,
            'trialDaysLeft' => SchoolBilling::trialDaysLeft($school),
            'invoices' => SchoolInvoice::where('school_id', $school->id)->where('status', '!=', 'void')->latest('issued_on')->get(),
        ]);
    }

    public function pdf(SchoolInvoice $invoice, PdfRenderer $pdf): Response
    {
        abort_unless($invoice->school_id === current_school()->id && $invoice->status !== 'void', 404);

        return $pdf->download('pdf.school-invoice', ['invoice' => $invoice, 'school' => current_school()], $invoice->invoice_no);
    }
}
