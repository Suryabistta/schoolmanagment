<?php

namespace App\Http\Requests\Admin\School;

use App\Enums\Gender;
use App\Enums\GuardianRelation;
use App\Enums\StudentStatus;
use App\Http\Requests\Admin\Concerns\AcceptsBsDates;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Rules\NepalPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    use AcceptsBsDates, EnrollmentRules, SchoolRules;

    public const MAX_GUARDIANS = 3;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-students');
    }

    protected function prepareForValidation(): void
    {
        $this->mergeBsDates(['date_of_birth', 'admitted_on']);
    }

    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'admission_no' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9\/\-]*$/', $this->uniqueInSchool('students', 'admission_no', $student?->id)],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'name_np' => ['nullable', 'string', 'max:150'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'blood_group' => ['nullable', 'string', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'emis_no' => ['nullable', 'string', 'max:30'],
            'birth_registration_no' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1950-01-01'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => [$student ? 'required' : 'nullable', Rule::enum(StudentStatus::class)],
            'admitted_on' => ['required', 'date', 'before_or_equal:'.today()->addYear()->toDateString()],
            'photo' => $this->imageRules(),
            'remove_photo' => ['boolean'],

            'guardians' => ['nullable', 'array', 'max:'.self::MAX_GUARDIANS],
            'guardians.*.name' => ['nullable', 'required_with:guardians.*.phone', 'string', 'max:150'],
            'guardians.*.phone' => ['nullable', 'required_with:guardians.*.name', 'string', 'max:20', new NepalPhone],
            'guardians.*.relation' => ['nullable', 'required_with:guardians.*.name', Rule::enum(GuardianRelation::class)],
            'guardians.*.email' => ['nullable', 'email', 'max:150'],
            'guardians.*.occupation' => ['nullable', 'string', 'max:100'],
            'primary_guardian' => ['nullable', 'integer', 'min:0', 'max:'.(self::MAX_GUARDIANS - 1)],

            // Enrollment is only set on create; afterwards it is managed on the profile page.
            ...($student ? [] : $this->enrollmentRules(false)),
        ];
    }

    public function messages(): array
    {
        return [
            'admission_no.regex' => __('Use letters, numbers, "/" and "-" only.'),
            'guardians.*.name.required_with' => __('Enter the guardian\'s name.'),
            'guardians.*.phone.required_with' => __('Enter the guardian\'s phone number.'),
            'guardians.*.relation.required_with' => __('Choose the relation.'),
            ...$this->bsDateMessages(['date_of_birth', 'admitted_on']),
        ];
    }

    /** @return array<string, mixed> */
    public function studentData(): array
    {
        $data = $this->safe()->only(['admission_no', 'first_name', 'last_name', 'name_np', 'gender', 'blood_group', 'emis_no', 'birth_registration_no', 'date_of_birth', 'address', 'status', 'admitted_on']);
        $data['status'] ??= StudentStatus::Active->value;

        return $data;
    }

    /** @return list<array{name: string, phone: string, relation: string, email: ?string, occupation: ?string, is_primary: bool}> */
    public function guardianRows(): array
    {
        $primary = (int) $this->input('primary_guardian', 0);

        return collect($this->validated('guardians') ?? [])
            ->map(fn ($row, $i) => [
                'name' => $row['name'] ?? null,
                'phone' => $row['phone'] ?? null,
                'relation' => $row['relation'] ?? null,
                'email' => $row['email'] ?? null,
                'occupation' => $row['occupation'] ?? null,
                'is_primary' => (int) $i === $primary,
            ])
            ->filter(fn ($row) => filled($row['name']) && filled($row['phone']))
            ->values()->all();
    }
}
