<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;

class FacilityImageRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', ...array_slice($this->imageRules(), 1)],
        ];
    }

    public function messages(): array
    {
        return [
            'images.required' => __('Choose at least one photo.'),
            'images.max' => __('Upload up to :count photos at a time.', ['count' => 20]),
            'images.*.image' => __('Each file must be a JPG, PNG or WebP image.'),
            'images.*.mimes' => __('Each file must be a JPG, PNG or WebP image.'),
            'images.*.max' => __('Each photo must be 4 MB or smaller.'),
        ];
    }
}
