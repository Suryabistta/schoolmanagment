<?php

namespace App\Http\Requests\Admin;

use App\Models\HomepageSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HomepageRequest extends FormRequest
{
    /** Icons offered for "Why choose us" items (Heroicons outline names). */
    public const ICONS = [
        'academic-cap' => 'Graduation cap', 'chart-bar' => 'Results chart', 'computer-desktop' => 'Computer',
        'heart' => 'Heart', 'trophy' => 'Trophy', 'shield-check' => 'Shield', 'book-open' => 'Book',
        'beaker' => 'Science', 'globe-asia-australia' => 'Globe', 'users' => 'People', 'sparkles' => 'Sparkles',
        'musical-note' => 'Music', 'truck' => 'Transport', 'check-badge' => 'Badge', 'light-bulb' => 'Idea',
    ];

    public const MAX_REASONS = 9;

    public function rules(): array
    {
        return [
            'sections' => ['required', 'array'],
            'sections.*' => ['array'],
            'sections.*.is_active' => ['boolean'],
            'sections.*.title' => ['nullable', 'string', 'max:255'],
            'sections.*.subtitle' => ['nullable', 'string', 'max:500'],
            'sections.*.ne_title' => ['nullable', 'string', 'max:255'],
            'sections.*.ne_subtitle' => ['nullable', 'string', 'max:500'],
            'sections.welcome.ne_content' => ['nullable', 'string', 'max:20000'],
            'sections.welcome.content' => ['nullable', 'string', 'max:20000'],
            'reasons' => ['nullable', 'array', 'max:'.self::MAX_REASONS],
            'reasons.*.title' => ['required', 'string', 'max:100'],
            'reasons.*.text' => ['required', 'string', 'max:300'],
            'reasons.*.icon' => ['required', Rule::in(array_keys(self::ICONS))],
        ];
    }

    public function attributes(): array
    {
        return ['reasons.*.title' => __('reason title'), 'reasons.*.text' => __('reason text'), 'reasons.*.icon' => __('icon')];
    }

    /** Only known section keys are kept. */
    public function sections(): array
    {
        return array_intersect_key($this->validated('sections'), array_flip(HomepageSection::KEYS));
    }
}
