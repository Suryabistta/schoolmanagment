<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NewsArticleRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        $id = $this->route('news')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules('news_articles', $id),
            'category_id' => ['nullable', $this->existsInSchool('news_categories')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:200000'],
            'featured_image' => $this->imageRules(),
            'remove_featured_image' => ['boolean'],
            'is_featured' => ['boolean'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function attributes(): array
    {
        return ['category_id' => __('category'), 'published_at' => __('publish date'), 'seo_title' => __('search title'), 'seo_description' => __('search description')];
    }
}
