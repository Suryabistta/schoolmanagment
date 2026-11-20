<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\AdmissionInquiryRequest;
use App\Models\AdmissionInquiry;
use App\Services\InquiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdmissionInquiryController extends Controller
{
    public function store(AdmissionInquiryRequest $request, InquiryService $inquiries): RedirectResponse
    {
        // Bots get the same response as people, but nothing is saved or emailed.
        $reference = $request->isSpam()
            ? 'ADM-'.now()->format('Y').'-0000'
            : $inquiries->submit(AdmissionInquiry::class, $request->inquiryData(), $request)->reference;

        return redirect()->route('admissions.thanks')->with('inquiry_reference', $reference);
    }

    /** Shows the reference from the session only, so nobody can look up others' inquiries by URL. */
    public function thanks(): View|RedirectResponse
    {
        if (! session('inquiry_reference')) {
            return redirect()->route('admissions');
        }

        return view('site.inquiry-thanks', ['reference' => session('inquiry_reference'), 'kind' => 'admission']);
    }
}
