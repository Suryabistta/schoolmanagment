<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Rules\ImagePixelLimit;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Validation rules that respect school boundaries. Validation queries bypass Eloquent scopes,
 * so uniqueness and existence must be limited to the current school explicitly.
 */
trait SchoolRules
{
    protected function uniqueInSchool(string $table, string $column, mixed $ignoreId = null): Unique
    {
        return Rule::unique($table, $column)->where('school_id', current_school()->id)->ignore($ignoreId);
    }

    protected function existsInSchool(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('school_id', current_school()->id);
    }

    /** Optional custom slug: lower-case words separated by hyphens. Blank means "generate from title". */
    protected function slugRules(string $table, mixed $ignoreId = null): array
    {
        return ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $this->uniqueInSchool($table, 'slug', $ignoreId)];
    }

    protected function imageRules(int $maxKb = 4096): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb, new ImagePixelLimit];
    }

    /** PDF only, checked by content (fileinfo) and by its "%PDF-" signature. */
    protected function pdfRules(int $maxKb = 10240): array
    {
        return ['nullable', 'file', 'mimetypes:application/pdf', 'mimes:pdf', 'max:'.$maxKb, function ($attribute, $file, $fail) {
            $handle = @fopen($file->getRealPath(), 'rb');
            $head = $handle ? fread($handle, 5) : '';
            if ($handle) {
                fclose($handle);
            }
            if ($head !== '%PDF-') {
                $fail(__('The file must be a valid PDF document.'));
            }
        }];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => __('Use lower-case letters, numbers and single hyphens, e.g. annual-sports-week.'),
        ];
    }
}
