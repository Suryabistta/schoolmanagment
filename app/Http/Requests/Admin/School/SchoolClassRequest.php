<?php

namespace App\Http\Requests\Admin\School;

use App\Enums\Stream;
use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function rules(): array
    {
        $current = $this->route('schoolClass');

        return [
            'name' => ['required', 'string', 'max:50', function ($attribute, $value, $fail) use ($current) {
                $exists = SchoolClass::where('name', $value)
                    ->where(fn ($q) => $this->filled('stream') ? $q->where('stream', $this->input('stream')) : $q->whereNull('stream'))
                    ->when($current, fn ($q) => $q->whereKeyNot($current->id))->exists();
                if ($exists) {
                    $fail($this->filled('stream') ? __('This class already exists for that stream.') : __('This class already exists.'));
                }
            }],
            'stream' => ['nullable', Rule::enum(Stream::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
