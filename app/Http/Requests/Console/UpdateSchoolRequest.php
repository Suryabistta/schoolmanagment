<?php

namespace App\Http\Requests\Console;

use App\Enums\SchoolStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-platform');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'subdomain' => StoreSchoolRequest::subdomainRules($this->route('school')->id),
            'plan_id' => ['required', 'exists:plans,id'],
            // A closed school keeps its status here: reopening (or the purge) has its own action.
            'status' => $this->route('school')->isClosed()
                ? ['prohibited']
                : ['required', Rule::enum(SchoolStatus::class)->only(SchoolStatus::selectable())],
            'trial_ends_at' => ['nullable', 'date', 'required_if:status,trial'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['subdomain' => strtolower(trim((string) $this->input('subdomain')))]);
    }
}
