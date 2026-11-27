<?php

namespace App\Http\Requests\Admin\School;

use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        $section = $this->route('section');
        $classId = $section?->school_class_id ?? $this->route('schoolClass')?->id;

        return [
            'name' => ['required', 'string', 'max:20', Rule::unique('sections', 'name')->where('school_class_id', $classId)->ignore($section?->id)],
            'class_teacher_id' => ['nullable', 'integer', $this->existsInSchool('staff')],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => __('This class already has a section with that name.')];
    }
}
