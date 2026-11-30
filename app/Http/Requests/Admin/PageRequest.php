<?php

namespace App\Http\Requests\Admin;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PageType::class)],
            'title' => ['required', 'string', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'slug' => $this->slugRules('pages', $this->route('page')?->id),
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:200000'],
            'image' => $this->imageRules(),
            'remove_image' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            // Principal's message only
            'data' => ['nullable', 'array'],
            'data.name' => ['nullable', 'string', 'max:150'],
            'data.designation' => ['nullable', 'string', 'max:150'],
            'data.qualification' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['data.name' => __('name'), 'data.designation' => __('designation'), 'data.qualification' => __('qualification'), 'excerpt' => __('summary'), 'seo_title' => __('search title'), 'seo_description' => __('search description')];
    }
}
