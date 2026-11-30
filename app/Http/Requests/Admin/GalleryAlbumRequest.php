<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GalleryAlbumRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRules('gallery_albums', $this->route('album')?->id),
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', $this->existsInSchool('gallery_categories')],
            'event_id' => ['nullable', $this->existsInSchool('events')->whereNull('deleted_at')],
            'album_date' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['category_id' => __('category'), 'event_id' => __('event'), 'album_date' => __('date')];
    }
}
