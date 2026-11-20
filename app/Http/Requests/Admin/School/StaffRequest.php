<?php

namespace App\Http\Requests\Admin\School;

use App\Enums\StaffStatus;
use App\Http\Requests\Admin\Concerns\AcceptsBsDates;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Rules\NepalPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    use AcceptsBsDates, SchoolRules;

    protected function prepareForValidation(): void
    {
        $this->mergeBsDates(['joined_on']);
    }

    public function rules(): array
    {
        $staff = $this->route('staffMember');

        return [
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', new NepalPhone],
            'email' => ['nullable', 'email', 'max:150'],
            'joined_on' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::enum(StaffStatus::class)],
            'user_id' => ['nullable', 'integer', $this->existsInSchool('users'), $this->uniqueInSchool('staff', 'user_id', $staff?->id)],
            'teacher_profile_id' => ['nullable', 'integer', $this->existsInSchool('teacher_profiles')],
        ];
    }

    public function messages(): array
    {
        return ['user_id.unique' => 'That account is already linked to another staff record.', ...$this->bsDateMessages(['joined_on'])];
    }

    /** Validated data with the phone normalised. */
    public function staffData(): array
    {
        $data = $this->validated();
        $data['phone'] = filled($data['phone'] ?? null) ? NepalPhone::normalize($data['phone']) : null;

        return $data;
    }
}
