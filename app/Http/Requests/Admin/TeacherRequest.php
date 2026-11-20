<?php

namespace App\Http\Requests\Admin;

use App\Enums\TeamGroup;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:150'],
            'group' => ['required', Rule::enum(TeamGroup::class)],
            'qualification' => ['nullable', 'string', 'max:255'],
            'experience' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'photo' => $this->imageRules(),
            'remove_photo' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
