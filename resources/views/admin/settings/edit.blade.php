@extends('layouts.admin')

@section('title', __('School settings'))

@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('School settings')]]" />@endsection

@php
    $tabs = ['general' => __('School'), 'contact' => __('Contact'), 'branding' => __('Branding'), 'social' => __('Social media'), 'seo' => __('Search & sharing'), 'footer' => __('Footer')];
    // App & features: the school's own switches (App\Services\SchoolFeatures), only those whose modules are on.
    if ($switches !== []) {
        $tabs = [...array_slice($tabs, 0, 1), 'features' => __('App & features'), ...array_slice($tabs, 1)];
    }
    $switchLabels = [
        'leave' => [__('Leave requests from the app'), __('Parents and staff ask for leave in the app. When off, admins still see past requests and decide waiting ones on the Leave page.')],
        'homework_submissions' => [__('Homework photo submissions'), __('Students and parents send photos of finished homework for teachers to check. When off, teachers can still check photos already sent.')],
        'staff_checkin' => [__('Staff check-in from the phone'), __('Staff check themselves in and out in the app. Off until you turn it on, because it changes how staff attendance is recorded. The office can always mark staff attendance.')],
        'event_replies' => [__('Event replies'), __('Parents answer Going, Maybe or Not going to events in the app. When off, replies already given stay on each event\'s page.')],
        'staff_alerts' => [__('Alerts to staff'), __('Phone alerts to staff about a new inquiry, a deposit to approve or a leave request.')],
    ];
    $mapEmbedHelp = __('In Google Maps choose Share → Embed a map, then copy only the link inside src="…".');
    // Open the first tab that has a validation error.
    $errorTab = collect([
        'general' => ['school_name', 'school_name_np', 'tagline', 'description', 'established_year', 'date_display', 'site_locale', 'weekly_off_days', 'attendance_lock_days', 'admission_number_format'],
        'features' => [...array_values($switches), 'staff_day_starts_at', 'staff_late_after_minutes'],
        'contact' => ['address', 'phone', 'phone_secondary', 'email', 'office_hours', 'map_embed_url', 'admission_phone', 'admission_email', 'notification_email'],
        'branding' => ['logo', 'favicon', 'color_primary', 'color_secondary', 'color_accent'],
        'social' => array_map(fn ($p) => "social.$p", $platforms),
        'seo' => ['share_image', 'google_site_verification'],
        'footer' => ['footer_about', 'copyright_text'],
    ])->search(fn ($fields) => $errors->hasAny($fields)) ?: 'general';
@endphp

@section('content')
    <x-admin.page-header :title="__('School settings')" :description="__('School details, the website, and the features parents and staff use in the app.')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data"
          x-data="{ tab: @js($errorTab), saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        {{-- Sections of the form: in-page tabs inside the card, so they read apart from the module tabs above. --}}
        <div class="panel">
            <div class="tab-list px-3 sm:px-4" role="tablist" aria-label="{{ __('Settings sections') }}">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" @click="tab = '{{ $key }}'"
                            :aria-selected="(tab === '{{ $key }}').toString()" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                            @keydown.arrow-right.prevent="$el.nextElementSibling?.click(); $el.nextElementSibling?.focus()"
                            @keydown.arrow-left.prevent="$el.previousElementSibling?.click(); $el.previousElementSibling?.focus()"
                            class="tab py-3.5">{{ $label }}</button>
                @endforeach
            </div>

            <div class="p-5 sm:p-6">
                <div id="panel-general" role="tabpanel" aria-labelledby="tab-general" x-show="tab === 'general'" x-transition:enter.opacity.duration.200ms class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="school_name" :label="__('School name')" :value="$values['school_name']" required maxlength="150" />
                    <x-admin.field name="school_name_np" :label="__('School name in Nepali')" :value="$values['school_name_np']" lang="ne" maxlength="150" />
                    <x-admin.field name="tagline" :label="__('Tagline')" :value="$values['tagline']" maxlength="200" />
                    <x-admin.field name="tagline_np" :label="__('Tagline (नेपाली)')" :value="$values['tagline_np'] ?? null" maxlength="200" lang="ne" :help="__('Shown on the Nepali website.')" />
                    <x-admin.field name="established_year" :label="__('Year established')" type="number" :value="$values['established_year']" min="1900" max="2100" :help="__('Gregorian year (AD), e.g. 1998.')" />
                    <div>
                        <label for="f-date_display" class="form-label">{{ __('Show dates as') }}</label>
                        <select id="f-date_display" name="date_display" class="form-input">
                            @foreach (['both' => __('AD with BS, e.g. 19 Nov 2026 (3 Mangsir 2083 BS)'), 'ad' => __('AD only (Gregorian)'), 'bs' => __('BS only (Bikram Sambat)')] as $v => $l)
                                <option value="{{ $v }}" @selected(old('date_display', $values['date_display']) === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        @error('date_display')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="f-site_locale" class="form-label">{{ __('Default website language') }}</label>
                        <select id="f-site_locale" name="site_locale" class="form-input">
                            @foreach (['en' => __('English'), 'ne' => __('नेपाली (Nepali)')] as $v => $l)
                                <option value="{{ $v }}" @selected(old('site_locale', $values['site_locale'] ?? 'en') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        <p class="form-help">{{ __('Visitors can still switch language from the website header.') }}</p>
                        @error('site_locale')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <fieldset>
                        <legend class="form-label">{{ __('Weekly days off') }}</legend>
                        @php($offDays = array_map('intval', old('weekly_off_days', explode(',', (string) ($values['weekly_off_days'] ?? '6')))))
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2">
                            @foreach (\App\Support\SchoolWeek::DAY_NAMES as $num => $name)
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="weekly_off_days[]" value="{{ $num }}" @checked(in_array($num, $offDays, true)) class="rounded border-line">
                                    {{ __($name) }}
                                </label>
                            @endforeach
                        </div>
                        <p class="form-help">{{ __('No attendance is taken on these days. Used by attendance, the calendar and the mobile app.') }}</p>
                        @error('weekly_off_days')<p class="form-error">{{ $message }}</p>@enderror
                    </fieldset>
                    @if (module_enabled('students'))
                        <div>
                            <label for="f-admission_number_format" class="form-label">{{ __('Admission numbers for new students') }}</label>
                            <select id="f-admission_number_format" name="admission_number_format" class="form-input">
                                @foreach (\App\Enums\AdmissionNumberFormat::options() as $v => $l)
                                    <option value="{{ $v }}" @selected(old('admission_number_format', $values['admission_number_format'] ?? 'sequential') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                            <p class="form-help">{{ __('Used when no number is typed on the admission form or in an import. Random numbers cannot be guessed from another student\'s, which protects the fee lookup and student app sign-in. Numbers already given never change.') }}</p>
                            @error('admission_number_format')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    @if (module_enabled('attendance'))
                        <x-admin.field name="attendance_lock_days" type="number" min="0" max="90" inputmode="numeric" :label="__('Lock attendance after (days)')"
                                       :value="$values['attendance_lock_days'] ?? \App\Services\Attendance\AttendanceService::DEFAULT_LOCK_DAYS"
                                       :help="__('Teachers can change attendance up to this many days back; older days only school admins can change. 0 = today only.')" />
                    @endif
                    <div class="grid grid-cols-1 gap-5 sm:col-span-2">
                        <x-admin.textarea name="description" :label="__('Short description')" :value="$values['description']" maxlength="1000"
                                          :help="__('One or two sentences. Used on the homepage and as the default search-engine description.')" />
                        <x-admin.textarea name="description_np" :label="__('Short description (नेपाली)')" :value="$values['description_np'] ?? null" maxlength="1000" lang="ne" />
                    </div>
                </div>

                @if ($switches !== [])
                    <div id="panel-features" role="tabpanel" aria-labelledby="tab-features" x-show="tab === 'features'" x-transition:enter.opacity.duration.200ms x-cloak class="max-w-2xl space-y-5">
                        <p class="text-sm text-muted">{{ __('Choose what parents and staff can do in the app. Turning a feature off hides it in the app; nothing already saved is deleted.') }}</p>
                        @foreach ($switches as $feature => $setting)
                            <x-admin.checkbox :name="$setting" :label="$switchLabels[$feature][0]" :checked="($values[$setting] ?? null) === '1'" :help="$switchLabels[$feature][1]" />
                            @if ($feature === 'staff_checkin')
                                {{-- When a check-in counts as late (StaffCheckIn). --}}
                                <div class="grid grid-cols-1 gap-5 ps-7 sm:grid-cols-2">
                                    <x-admin.field name="staff_day_starts_at" type="time" :label="__('Staff day starts at')"
                                                   :value="$values['staff_day_starts_at'] ?? \App\Services\Attendance\StaffCheckIn::DEFAULT_DAY_STARTS_AT"
                                                   :help="__('Staff check in from the app with the server\'s clock. No location is recorded.')" />
                                    <x-admin.field name="staff_late_after_minutes" type="number" min="0" max="240" inputmode="numeric" :label="__('Late after (minutes)')"
                                                   :value="$values['staff_late_after_minutes'] ?? \App\Services\Attendance\StaffCheckIn::DEFAULT_LATE_AFTER_MINUTES"
                                                   :help="__('A check-in this many minutes after the start time is marked late.')" />
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif

                <div id="panel-contact" role="tabpanel" aria-labelledby="tab-contact" x-show="tab === 'contact'" x-transition:enter.opacity.duration.200ms x-cloak class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2"><x-admin.field name="address" :label="__('Address')" :value="$values['address']" :placeholder="__('Ward no., Municipality, District, Province')" /></div>
                    <x-admin.field name="phone" :label="__('Main phone')" type="tel" :value="$values['phone']" placeholder="+977-1-5XXXXXX" />
                    <x-admin.field name="phone_secondary" :label="__('Other phone')" type="tel" :value="$values['phone_secondary']" placeholder="98XXXXXXXX" />
                    <x-admin.field name="email" :label="__('Public email')" type="email" :value="$values['email']" />
                    <x-admin.field name="office_hours" :label="__('Office hours')" :value="$values['office_hours']" />
                    <x-admin.field name="admission_phone" :label="__('Admissions phone')" type="tel" :value="$values['admission_phone']" :help="__('Leave empty to use the main phone.')" />
                    <x-admin.field name="admission_email" :label="__('Admissions email')" type="email" :value="$values['admission_email']" :help="__('Leave empty to use the public email.')" />
                    <div class="sm:col-span-2">
                        <x-admin.field name="notification_email" :label="__('Send form notifications to')" type="email" :value="$values['notification_email']"
                                       :help="__('Admission inquiries and contact messages are emailed here. Not shown on the website.')" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-admin.field name="map_embed_url" :label="__('Google Maps embed link')" type="url" :value="$values['map_embed_url']" placeholder="https://www.google.com/maps/embed?pb=…"
                                       :help="$mapEmbedHelp" />
                    </div>
                </div>

                <div id="panel-branding" role="tabpanel" aria-labelledby="tab-branding" x-show="tab === 'branding'" x-transition:enter.opacity.duration.200ms x-cloak class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <x-admin.image-field name="logo" :label="__('Logo')" :current="$values['logo']" :help="__('PNG, JPG or WebP, up to 2 MB. A square or wide logo on a transparent background works best.')" />
                        <x-admin.image-field name="favicon" :label="__('Browser tab icon')" :current="$values['favicon']" accept="image/png" :help="__('Square PNG, up to 512 × 512 px.')" />
                    </div>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        @foreach (['color_primary' => __('Primary colour'), 'color_secondary' => __('Link colour'), 'color_accent' => __('Accent colour')] as $key => $label)
                            <div x-data="{ c: @js(old($key, $values[$key])) }">
                                <label for="f-{{ $key }}" class="form-label">{{ $label }}</label>
                                <div class="flex gap-2">
                                    <input type="color" x-model="c" class="h-10 w-12 shrink-0 cursor-pointer rounded border border-slate-300 bg-white p-1" aria-label="{{ __(':label picker', ['label' => $label]) }}">
                                    <input id="f-{{ $key }}" name="{{ $key }}" type="text" x-model="c" class="form-input font-mono uppercase" pattern="#[0-9A-Fa-f]{6}" required>
                                </div>
                                @error($key)<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <p class="form-help">{{ __('White text is shown on the primary colour, and links use the link colour on white. If either is too light to read, it is darkened a little when you save.') }}</p>
                </div>

                <div id="panel-social" role="tabpanel" aria-labelledby="tab-social" x-show="tab === 'social'" x-transition:enter.opacity.duration.200ms x-cloak class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach ($platforms as $platform)
                        <x-admin.field :name="'social['.$platform.']'" :id="'f-social-'.$platform" :label="$platform === 'x' ? 'X (Twitter)' : ucfirst($platform)"
                                       type="url" :value="$social[$platform] ?? null" placeholder="https://" />
                    @endforeach
                    <p class="form-help sm:col-span-2">{{ __('Leave a field empty to hide that icon on the website.') }}</p>
                </div>

                <div id="panel-seo" role="tabpanel" aria-labelledby="tab-seo" x-show="tab === 'seo'" x-transition:enter.opacity.duration.200ms x-cloak class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <x-admin.image-field name="share_image" :label="__('Share image')" :current="$values['share_image']"
                                         :help="__('Shown when a page is shared on Facebook, Viber or WhatsApp and the page has no photo of its own. 1200 × 630 px works best.')" />
                    <div class="space-y-5">
                        <x-admin.field name="google_site_verification" :label="__('Google Search Console code')" :value="$values['google_site_verification']" maxlength="200"
                                       :help="__('In Search Console choose the HTML tag method and paste the tag or just the code.')" />
                        <div class="rounded-(--radius-control) bg-surface p-4 text-sm text-muted">
                            <p>{{ __('Sitemap for search engines:') }}</p>
                            <p class="mt-1 font-medium break-all text-ink">{{ current_school()?->url('sitemap.xml') }}</p>
                        </div>
                    </div>
                </div>

                <div id="panel-footer" role="tabpanel" aria-labelledby="tab-footer" x-show="tab === 'footer'" x-transition:enter.opacity.duration.200ms x-cloak class="grid gap-5">
                    <x-admin.textarea name="footer_about" :label="__('Footer introduction')" :value="$values['footer_about']" maxlength="500" :help="__('Leave empty to use the short description.')" />
                    <x-admin.textarea name="footer_about_np" :label="__('Footer introduction (नेपाली)')" :value="$values['footer_about_np'] ?? null" maxlength="500" lang="ne" />
                    <x-admin.field name="copyright_text" :label="__('Copyright line')" :value="$values['copyright_text']" maxlength="200" :placeholder="__('© :year :school. All rights reserved.', ['year' => now()->year, 'school' => $values['school_name']])" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.dashboard')" :submit="__('Save settings')" />
    </form>
@endsection
