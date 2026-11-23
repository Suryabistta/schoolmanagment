<?php

namespace App\Http\Requests\Site;

use App\Http\Requests\Site\Concerns\GuardsAgainstSpam;
use App\Rules\NepalPhone;
use Illuminate\Foundation\Http\FormRequest;

class AdmissionInquiryRequest extends FormRequest
{
    use GuardsAgainstSpam;

    protected $errorBag = 'inquiry';

    public function rules(): array
    {
        return [
            'guardian_name' => ['required', 'string', 'max:100'],
            'student_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', new NepalPhone],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'applying_grade' => ['required', 'string', 'max:50'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'guardian_name' => __("parent or guardian's name"),
            'student_name' => __("student's name"),
            'applying_grade' => __('grade'),
        ];
    }

    public function messages(): array
    {
        return ['consent.accepted' => __('Please agree that the school may contact you about this inquiry.')];
    }

    public function inquiryData(): array
    {
        return [...$this->safe()->except('consent'), 'phone' => $this->normalizedPhone($this->input('phone'))];
    }
}
