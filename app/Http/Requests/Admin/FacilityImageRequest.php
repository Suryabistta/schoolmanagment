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
            'images.required' => 'Choose at least one photo.',
            'images.max' => 'Upload up to 20 photos at a time.',
            'images.*.image' => 'Each file must be a JPG, PNG or WebP image.',
            'images.*.mimes' => 'Each file must be a JPG, PNG or WebP image.',
            'images.*.max' => 'Each photo must be 4 MB or smaller.',
        ];
    }
}
