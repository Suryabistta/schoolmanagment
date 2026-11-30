<?php

namespace App\Http\Requests\Admin;

use App\Enums\AchievementCategory;
use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AchievementRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(AchievementCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'achieved_on' => ['nullable', 'date', 'before_or_equal:today'],
            'image' => $this->imageRules(),
            'remove_image' => ['boolean'],
            'is_highlighted' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['achieved_on' => __('date achieved')];
    }
}
