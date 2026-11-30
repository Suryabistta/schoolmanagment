<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicProgramRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules('academic_programs', $this->route('academic_program')?->id),
            'grade_range' => ['nullable', 'string', 'max:60'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:200000'],
            'image' => $this->imageRules(),
            'remove_image' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['grade_range' => __('grades')];
    }
}
