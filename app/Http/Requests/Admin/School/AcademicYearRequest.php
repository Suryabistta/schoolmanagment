<?php

namespace App\Http\Requests\Admin\School;

use App\Http\Requests\Admin\Concerns\AcceptsBsDates;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;

class AcademicYearRequest extends FormRequest
{
    use AcceptsBsDates, SchoolRules;

    protected function prepareForValidation(): void
    {
        $this->mergeBsDates(['starts_on', 'ends_on']);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:20', 'regex:/^[0-9][0-9\/\- ]*$/', $this->uniqueInSchool('academic_years', 'name', $this->route('academicYear')?->id)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['name.regex' => __('Use the BS year, e.g. 2083 (or 2083/84).'), 'name.unique' => __('This academic year already exists.'), ...$this->bsDateMessages(['starts_on', 'ends_on'])];
    }
}
