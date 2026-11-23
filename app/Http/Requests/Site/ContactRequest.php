<?php

namespace App\Http\Requests\Site;

use App\Http\Requests\Site\Concerns\GuardsAgainstSpam;
use App\Rules\NepalPhone;
use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    use GuardsAgainstSpam;

    protected $errorBag = 'contact';

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // At least one way to reply.
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:20', new NepalPhone],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => __('Give an email address or a phone number so we can reply.'),
            'phone.required_without' => __('Give a phone number or an email address so we can reply.'),
        ];
    }

    public function inquiryData(): array
    {
        return [...$this->safe()->all(), 'phone' => $this->normalizedPhone($this->input('phone'))];
    }
}
