<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdmissionNumberFormat;
use App\Models\SocialLink;
use App\Rules\ImagePixelLimit;
use App\Services\SchoolFeatures;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    public function rules(): array
    {
        $hex = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', new ImagePixelLimit];

        return [
            'school_name' => ['required', 'string', 'max:150'],
            'school_name_np' => ['nullable', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'tagline_np' => ['nullable', 'string', 'max:200'],
            'description_np' => ['nullable', 'string', 'max:1000'],
            'footer_about_np' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'established_year' => ['nullable', 'integer', 'between:1900,2100'],
            'date_display' => ['required', 'in:both,ad,bs'],
            'site_locale' => ['sometimes', 'in:en,ne'],
            'weekly_off_days' => ['sometimes', 'array', 'min:1', 'max:3'],
            'weekly_off_days.*' => ['integer', 'between:0,6'],
            'attendance_lock_days' => ['sometimes', 'integer', 'between:0,90'],
            // Staff checking in from the app: late after the start time plus these minutes (StaffCheckIn).
            'staff_day_starts_at' => ['sometimes', 'date_format:H:i'],
            'staff_late_after_minutes' => ['sometimes', 'integer', 'between:0,240'],
            // Only on the form when the students module is on; existing numbers never change.
            'admission_number_format' => ['sometimes', Rule::enum(AdmissionNumberFormat::class)],
            // App & features switches, each on the form only while its modules are on (SchoolFeatures).
            ...array_fill_keys(array_column(SchoolFeatures::SWITCHES, 'setting'), ['sometimes', 'boolean']),

            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'phone_secondary' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'office_hours' => ['nullable', 'string', 'max:150'],
            'map_embed_url' => ['nullable', 'url', 'max:2000', 'starts_with:https://www.google.com/maps/embed'],
            'admission_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'admission_email' => ['nullable', 'email', 'max:150'],
            'notification_email' => ['nullable', 'email', 'max:150'],

            'color_primary' => $hex,
            'color_secondary' => $hex,
            'color_accent' => $hex,
            'logo' => $image,
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:512', 'dimensions:max_width=512,max_height=512'],
            'remove_logo' => ['boolean'],
            'remove_favicon' => ['boolean'],

            'share_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=600,min_height=315', new ImagePixelLimit],
            'remove_share_image' => ['boolean'],
            // Only the token from Google's <meta name="google-site-verification" content="…"> tag.
            'google_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],

            'footer_about' => ['nullable', 'string', 'max:500'],
            'copyright_text' => ['nullable', 'string', 'max:200'],

            'social' => ['array'],
            'social.*' => ['nullable', 'url:https', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['map_embed_url' => __('Google Maps embed URL'), 'share_image' => __('share image'), 'google_site_verification' => __('verification code'), 'attendance_lock_days' => __('attendance lock'), 'staff_day_starts_at' => __('staff start time'), 'staff_late_after_minutes' => __('late after'), 'admission_number_format' => __('admission number format')];
    }

    public function socialLinks(): array
    {
        return collect($this->validated('social', []))
            ->only(SocialLink::PLATFORMS)
            ->filter()
            ->all();
    }

    protected function prepareForValidation(): void
    {
        // Accept the whole <meta …> tag pasted from Search Console and keep only the code.
        if (preg_match('/content=["\']([^"\']+)["\']/', (string) $this->input('google_site_verification'), $m)) {
            $this->merge(['google_site_verification' => $m[1]]);
        }

        $this->merge(['social' => array_intersect_key((array) $this->input('social', []), array_flip(SocialLink::PLATFORMS))]);
    }
}
