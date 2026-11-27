<?php

namespace App\Http\Requests\Console;

use App\Enums\SchoolStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-platform');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'subdomain' => self::subdomainRules(),
            'plan_id' => ['required', 'exists:plans,id'],
            'status' => ['required', Rule::enum(SchoolStatus::class)->only(SchoolStatus::selectable())],
            'trial_ends_at' => ['nullable', 'date', 'required_if:status,trial'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'admin_password' => ['required', Password::defaults()],
        ];
    }

    /** DNS-label rules: lower-case letters, digits and hyphens, not reserved, unique. */
    public static function subdomainRules(?int $ignoreId = null): array
    {
        return [
            'required', 'string', 'min:3', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',
            Rule::notIn(config('tenancy.reserved_subdomains')),
            Rule::unique('schools', 'subdomain')->ignore($ignoreId),
        ];
    }

    public function messages(): array
    {
        return [
            'subdomain.regex' => __('Use lower-case letters, numbers and hyphens only, not starting or ending with a hyphen.'),
            'subdomain.not_in' => __('This subdomain is reserved by the platform.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['subdomain' => strtolower(trim((string) $this->input('subdomain')))]);
    }
}
