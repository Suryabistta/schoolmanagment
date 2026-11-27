<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'slug' => $this->slugRules('events', $this->route('event')?->id),
            'description' => ['nullable', 'string', 'max:100000'],
            'image' => $this->imageRules(),
            'remove_image' => ['boolean'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_cancelled' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['starts_at' => __('start'), 'ends_at' => __('end'), 'seo_title' => __('search title'), 'seo_description' => __('search description')];
    }
}
