<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\SchoolRules;
use Illuminate\Foundation\Http\FormRequest;

class HeroSlideRequest extends FormRequest
{
    use SchoolRules;

    public function rules(): array
    {
        return [
            'heading' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => $this->imageRules(6144),
            'remove_image' => ['boolean'],
            'primary_label' => ['nullable', 'string', 'max:50', 'required_with:primary_url'],
            'primary_url' => ['nullable', 'string', 'max:500', $this->linkRule()],
            'secondary_label' => ['nullable', 'string', 'max:50', 'required_with:secondary_url'],
            'secondary_url' => ['nullable', 'string', 'max:500', $this->linkRule()],
            'is_active' => ['boolean'],
        ];
    }

    /** A page on this site ("/admissions") or a secure external link ("https://…"). Blocks javascript:, //host, http:. */
    private function linkRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            $ok = (str_starts_with($value, '/') && ! str_starts_with($value, '//') && ! str_contains($value, '\\'))
                || (str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL));

            if (! $ok) {
                $fail('Use a page on this site starting with "/" (e.g. /admissions) or a full link starting with https://.');
            }
        };
    }
}
