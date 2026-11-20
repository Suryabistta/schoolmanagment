<?php

namespace App\Http\Requests\Admin\Exams;

use App\Http\Requests\Admin\Concerns\AcceptsBsDates;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamTermRequest extends FormRequest
{
    use AcceptsBsDates, SchoolRules;

    protected function prepareForValidation(): void
    {
        $this->mergeBsDates(['starts_on', 'result_on']);
    }

    public function rules(): array
    {
        $term = $this->route('term');

        return [
            'academic_year_id' => [$term ? 'prohibited' : 'required', 'integer', $this->existsInSchool('academic_years')],
            'name' => ['required', 'string', 'max:100', Rule::unique('exam_terms')->where('academic_year_id', $term?->academic_year_id ?? $this->integer('academic_year_id'))->ignore($term)],
            'name_np' => ['nullable', 'string', 'max:100'],
            'weightage' => ['required', 'integer', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'starts_on' => ['nullable', 'date'],
            'result_on' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'This year already has an exam with that name.', ...$this->bsDateMessages(['starts_on', 'result_on'])];
    }
}
