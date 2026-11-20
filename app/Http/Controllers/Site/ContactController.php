<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ContactRequest;
use App\Models\ContactInquiry;
use App\Services\InquiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('site.contact');
    }

    public function store(ContactRequest $request, InquiryService $inquiries): RedirectResponse
    {
        $reference = $request->isSpam()
            ? 'MSG-'.now()->format('Y').'-0000'
            : $inquiries->submit(ContactInquiry::class, $request->inquiryData(), $request)->reference;

        return redirect()->route('contact.thanks')->with('inquiry_reference', $reference);
    }

    public function thanks(): View|RedirectResponse
    {
        if (! session('inquiry_reference')) {
            return redirect()->route('contact');
        }

        return view('site.inquiry-thanks', ['reference' => session('inquiry_reference'), 'kind' => 'contact']);
    }
}
