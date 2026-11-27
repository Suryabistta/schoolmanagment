@extends('layouts.admin')

@section('title', 'Website settings')

@section('breadcrumbs')
    <li aria-hidden="true">/</li>
    <li class="text-ink" aria-current="page">Website settings</li>
@endsection

@php
    $tabs = ['general' => 'School', 'contact' => 'Contact', 'branding' => 'Branding', 'social' => 'Social media', 'seo' => 'Search & sharing', 'footer' => 'Footer'];
    // Open the first tab that has a validation error.
    $errorTab = collect([
        'general' => ['school_name', 'school_name_np', 'tagline', 'description', 'established_year', 'date_display', 'site_locale', 'weekly_off_days', 'attendance_lock_days'],
        'contact' => ['address', 'phone', 'phone_secondary', 'email', 'office_hours', 'map_embed_url', 'admission_phone', 'admission_email', 'notification_email'],
        'branding' => ['logo', 'favicon', 'color_primary', 'color_secondary', 'color_accent'],
        'social' => array_map(fn ($p) => "social.$p", $platforms),
        'seo' => ['share_image', 'google_site_verification'],
        'footer' => ['footer_about', 'copyright_text'],
    ])->search(fn ($fields) => $errors->hasAny($fields)) ?: 'general';
@endphp

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-ink">Website settings</h1>
    <p class="mt-1 text-sm text-muted">These details appear across the public website.</p>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data"
          x-data="{ tab: @js($errorTab), saving: false }" @submit="saving = true" class="mt-6">
        @csrf
        @method('PUT')

        <div class="-mx-4 overflow-x-auto border-b border-line px-4 sm:mx-0 sm:px-0" role="tablist">
            <div class="flex gap-1">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
                            class="-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <div class="panel mt-6 p-5 sm:p-6">
            <div x-show="tab === 'general'" class="grid gap-5 sm:grid-cols-2">
                <x-admin.field name="school_name" label="School name" :value="$values['school_name']" required maxlength="150" />
                <x-admin.field name="school_name_np" label="School name in Nepali" :value="$values['school_name_np']" lang="ne" maxlength="150" />
                <x-admin.field name="tagline" label="Tagline" :value="$values['tagline']" maxlength="200" />
                <x-admin.field name="tagline_np" label="Tagline (नेपाली)" :value="$values['tagline_np'] ?? null" maxlength="200" lang="ne" help="Shown on the Nepali website." />
                <x-admin.field name="established_year" label="Year established" type="number" :value="$values['established_year']" min="1900" max="2100" help="Gregorian year (AD), e.g. 1998." />
                <div>
                    <label for="f-date_display" class="form-label">Show dates as</label>
                    <select id="f-date_display" name="date_display" class="form-input">
                        @foreach (['both' => 'AD with BS, e.g. 19 Nov 2026 (3 Mangsir 2083 BS)', 'ad' => 'AD only (Gregorian)', 'bs' => 'BS only (Bikram Sambat)'] as $v => $l)
                            <option value="{{ $v }}" @selected(old('date_display', $values['date_display']) === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                    @error('date_display')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="f-site_locale" class="form-label">Default website language</label>
                    <select id="f-site_locale" name="site_locale" class="form-input">
                        @foreach (['en' => 'English', 'ne' => 'नेपाली (Nepali)'] as $v => $l)
                            <option value="{{ $v }}" @selected(old('site_locale', $values['site_locale'] ?? 'en') === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <p class="form-help">Visitors can still switch language from the website header.</p>
                    @error('site_locale')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <fieldset>
                    <legend class="form-label">Weekly days off</legend>
                    @php($offDays = array_map('intval', old('weekly_off_days', explode(',', (string) ($values['weekly_off_days'] ?? '6')))))
                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2">
                        @foreach (\App\Support\SchoolWeek::DAY_NAMES as $num => $name)
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" name="weekly_off_days[]" value="{{ $num }}" @checked(in_array($num, $offDays, true)) class="rounded border-line">
                                {{ $name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-muted">No attendance is taken on these days. Used by attendance, the calendar and the mobile app.</p>
                    @error('weekly_off_days')<p class="form-error">{{ $message }}</p>@enderror
                </fieldset>
                @if (module_enabled('attendance'))
                    <x-admin.field name="attendance_lock_days" type="number" min="0" max="90" inputmode="numeric" :label="__('Lock attendance after (days)')"
                                   :value="$values['attendance_lock_days'] ?? \App\Services\Attendance\AttendanceService::DEFAULT_LOCK_DAYS"
                                   :help="__('Teachers can change attendance up to this many days back; older days only school admins can change. 0 = today only.')" />
                @endif
                <div class="sm:col-span-2">
                    <x-admin.textarea name="description_np" label="Short description (नेपाली)" :value="$values['description_np'] ?? null" maxlength="1000" lang="ne" />
                    <x-admin.textarea name="description" label="Short description" :value="$values['description']" maxlength="1000"
                                      help="One or two sentences. Used on the homepage and as the default search-engine description." />
                </div>
            </div>

            <div x-show="tab === 'contact'" x-cloak class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-admin.field name="address" label="Address" :value="$values['address']" placeholder="Ward no., Municipality, District, Province" /></div>
                <x-admin.field name="phone" label="Main phone" type="tel" :value="$values['phone']" placeholder="+977-1-5XXXXXX" />
                <x-admin.field name="phone_secondary" label="Other phone" type="tel" :value="$values['phone_secondary']" placeholder="98XXXXXXXX" />
                <x-admin.field name="email" label="Public email" type="email" :value="$values['email']" />
                <x-admin.field name="office_hours" label="Office hours" :value="$values['office_hours']" />
                <x-admin.field name="admission_phone" label="Admissions phone" type="tel" :value="$values['admission_phone']" help="Leave empty to use the main phone." />
                <x-admin.field name="admission_email" label="Admissions email" type="email" :value="$values['admission_email']" help="Leave empty to use the public email." />
                <div class="sm:col-span-2">
                    <x-admin.field name="notification_email" label="Send form notifications to" type="email" :value="$values['notification_email']"
                                   help="Admission inquiries and contact messages are emailed here. Not shown on the website." />
                </div>
                <div class="sm:col-span-2">
                    <x-admin.field name="map_embed_url" label="Google Maps embed link" type="url" :value="$values['map_embed_url']" placeholder="https://www.google.com/maps/embed?pb=…"
                                   help="In Google Maps choose Share → Embed a map, then copy only the link inside src=&quot;…&quot;." />
                </div>
            </div>

            <div x-show="tab === 'branding'" x-cloak class="space-y-6">
                <div class="grid gap-6 sm:grid-cols-2">
                    <x-admin.image-field name="logo" label="Logo" :current="$values['logo']" help="PNG, JPG or WebP, up to 2 MB. A square or wide logo on a transparent background works best." />
                    <x-admin.image-field name="favicon" label="Browser tab icon" :current="$values['favicon']" accept="image/png" help="Square PNG, up to 512 × 512 px." />
                </div>
                <div class="grid gap-5 sm:grid-cols-3">
                    @foreach (['color_primary' => 'Primary colour', 'color_secondary' => 'Link colour', 'color_accent' => 'Accent colour'] as $key => $label)
                        <div x-data="{ c: @js(old($key, $values[$key])) }">
                            <label for="f-{{ $key }}" class="form-label">{{ $label }}</label>
                            <div class="flex gap-2">
                                <input type="color" x-model="c" class="h-10 w-12 shrink-0 cursor-pointer rounded border border-slate-300 bg-white p-1" aria-label="{{ $label }} picker">
                                <input id="f-{{ $key }}" name="{{ $key }}" type="text" x-model="c" class="form-input font-mono uppercase" pattern="#[0-9A-Fa-f]{6}" required>
                            </div>
                            @error($key)<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <p class="form-help">{{ __('White text is shown on the primary colour, and links use the link colour on white. If either is too light to read, it is darkened a little when you save.') }}</p>
            </div>

            <div x-show="tab === 'social'" x-cloak class="grid gap-5 sm:grid-cols-2">
                @foreach ($platforms as $platform)
                    <x-admin.field :name="'social['.$platform.']'" :id="'f-social-'.$platform" :label="$platform === 'x' ? 'X (Twitter)' : ucfirst($platform)"
                                   type="url" :value="$social[$platform] ?? null" placeholder="https://" />
                @endforeach
                <p class="form-help sm:col-span-2">Leave a field empty to hide that icon on the website.</p>
            </div>

            <div x-show="tab === 'seo'" x-cloak class="grid gap-6 sm:grid-cols-2">
                <x-admin.image-field name="share_image" label="Share image" :current="$values['share_image']"
                                     help="Shown when a page is shared on Facebook, Viber or WhatsApp and the page has no photo of its own. 1200 × 630 px works best." />
                <div class="space-y-5">
                    <x-admin.field name="google_site_verification" label="Google Search Console code" :value="$values['google_site_verification']" maxlength="200"
                                   help="In Search Console choose the HTML tag method and paste the tag or just the code." />
                    <div class="rounded-(--radius-control) bg-slate-50 p-4 text-sm text-muted">
                        <p>Sitemap for search engines:</p>
                        <p class="mt-1 font-medium break-all text-ink">{{ current_school()?->url('sitemap.xml') }}</p>
                    </div>
                </div>
            </div>

            <div x-show="tab === 'footer'" x-cloak class="grid gap-5">
                <x-admin.textarea name="footer_about" label="Footer introduction" :value="$values['footer_about']" maxlength="500" help="Leave empty to use the short description." />
                <x-admin.textarea name="footer_about_np" label="Footer introduction (नेपाली)" :value="$values['footer_about_np'] ?? null" maxlength="500" lang="ne" />
                <x-admin.field name="copyright_text" label="Copyright line" :value="$values['copyright_text']" maxlength="200" :placeholder="'© '.now()->year.' '.$values['school_name'].'. All rights reserved.'" />
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="btn btn-primary" :disabled="saving">
                <svg x-show="saving" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3"/></svg>
                Save settings
            </button>
        </div>
    </form>
@endsection
