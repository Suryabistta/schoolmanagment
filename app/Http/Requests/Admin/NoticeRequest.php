<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NoticeRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules('notices', $this->route('notice')?->id),
            'category_id' => ['nullable', $this->existsInSchool('notice_categories')],
            'audience' => ['nullable', 'string', 'regex:/^(class|section):\d+$/'],
            'description' => ['nullable', 'string', 'max:100000'],
            'attachment' => $this->pdfRules(),
            'remove_attachment' => ['boolean'],
            'is_pinned' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['category_id' => __('category'), 'attachment' => __('PDF'), 'published_at' => __('publish date'), 'expires_at' => __('expiry date')];
    }
}
