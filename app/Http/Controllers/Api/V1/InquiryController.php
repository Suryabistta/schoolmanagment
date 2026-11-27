<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\AdmissionInquiryRequest;
use App\Http\Requests\Api\ContactRequest;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Services\InquiryService;
use Illuminate\Http\JsonResponse;

/**
 * Same forms as the website, same InquiryService (reference numbers, emails, admin list).
 * The app shows the returned reference; it is never retrievable again through the API.
 */
class InquiryController extends ApiController
{
    public function admission(AdmissionInquiryRequest $request, InquiryService $inquiries): JsonResponse
    {
        // Bots that fill the honeypot get the same response as people, but nothing is saved or emailed.
        $reference = $request->isSpam()
            ? 'ADM-'.now()->format('Y').'-0000'
            : $inquiries->submit(AdmissionInquiry::class, $request->inquiryData(), $request)->reference;

        return response()->json(['data' => [
            'reference' => $reference,
            'message' => 'Thank you. The admissions office will contact you soon.',
        ]], 201);
    }

    public function contact(ContactRequest $request, InquiryService $inquiries): JsonResponse
    {
        $reference = $request->isSpam()
            ? 'MSG-'.now()->format('Y').'-0000'
            : $inquiries->submit(ContactInquiry::class, $request->inquiryData(), $request)->reference;

        return response()->json(['data' => [
            'reference' => $reference,
            'message' => 'Thank you. The school will reply soon.',
        ]], 201);
    }
}
