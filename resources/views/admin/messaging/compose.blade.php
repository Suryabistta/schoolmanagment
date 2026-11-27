@extends('layouts.admin')

@section('title', __('Compose SMS Broadcast'))
@section('breadcrumbs')
    <x-admin.crumbs :items="$fullAccess
        ? [['label' => __('SMS & Alerts'), 'url' => route('admin.messaging.index')], ['label' => __('Compose SMS')]]
        : [['label' => __('Compose SMS')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Compose SMS Broadcast')" :description="$fullAccess ? __('Send instant SMS announcements, notices, or alerts to guardians or faculty.') : __('Send an SMS to the guardians of the sections where you are the class teacher.')">
        @if ($fullAccess)
            <a href="{{ route('admin.messaging.index') }}" class="btn btn-secondary">{{ __('Back to SMS overview') }}</a>
        @endif
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 max-w-2xl rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please correct the following:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $gatewayReady)
        <div class="mb-6 max-w-2xl rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <p class="font-semibold">{{ __('No SMS gateway is configured, so no SMS can be sent.') }}</p>
            @if ($fullAccess)
                <p class="mt-1 text-xs">{!! __('Add your Sparrow SMS or Aakash SMS details in <a href=":url" class="font-semibold underline">Gateway settings</a> first.', ['url' => e(route('admin.messaging.settings'))]) !!}</p>
            @else
                <p class="mt-1 text-xs">{{ __('Ask a school admin to set up the SMS gateway.') }}</p>
            @endif
        </div>
    @elseif ($testMode)
        <div class="mb-6 max-w-2xl rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            {{ __('Test mode: messages are recorded in the log but not sent to any phone.') }}
        </div>
    @endif

    <div class="max-w-2xl" x-data="{
        target: @js(old('target', $fullAccess ? 'all_guardians' : 'sections')),
        message: @js(old('message', $defaultMessage)),
        gsmBasic: @js($gsm7Basic),
        gsmExtended: @js($gsm7Extended),
        get sms() {
            let septets = 0;
            let gsm = true;
            for (const character of this.message) {
                if (this.gsmBasic.includes(character)) { septets += 1; }
                else if (this.gsmExtended.includes(character)) { septets += 2; }
                else { gsm = false; break; }
            }
            const length = gsm ? septets : this.message.length;
            const single = gsm ? {{ \App\Services\Sms\SmsSegments::GSM7_SINGLE }} : {{ \App\Services\Sms\SmsSegments::UNICODE_SINGLE }};
            const part = gsm ? {{ \App\Services\Sms\SmsSegments::GSM7_PART }} : {{ \App\Services\Sms\SmsSegments::UNICODE_PART }};
            const parts = length === 0 ? 0 : (length <= single ? 1 : Math.ceil(length / part));
            return { gsm, length, parts, limit: parts > 1 ? parts * part : single };
        },
        setTemplate(t) {
            if (t === 'closure') {
                this.message = @js(__('Urgent Notice: Due to unexpected weather conditions/bandh, the school will remain closed today. Regular classes resume tomorrow. - :school', ['school' => current_school()?->name]));
            } else if (t === 'meeting') {
                this.message = @js(__('Dear Guardian, you are cordially invited to the Parent-Teacher Meeting on Saturday at 10:00 AM at the school hall. - :school', ['school' => current_school()?->name]));
            } else if (t === 'holiday') {
                this.message = @js(__('Notice: The school will remain closed from tomorrow on the occasion of the upcoming festival holidays. Happy Holidays! - :school', ['school' => current_school()?->name]));
            }
        }
    }">
        <form method="POST" action="{{ route('admin.messaging.preview') }}" class="card p-6 space-y-6">
            @csrf

            @php($selectedSections = array_map('intval', (array) old('section_ids', [])))

            @if ($fullAccess)
                <fieldset>
                    <legend class="form-label required">{{ __('Select Recipient Target') }}</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-1">
                        @foreach ([
                            'all_guardians' => [__('All Parents / Guardians'), __('Whole school broadcast')],
                            'class' => [__('A whole class'), __('Guardians in every section of one class')],
                            'sections' => [__('Selected sections'), __('Guardians of one or more sections')],
                            'all_staff' => [__('Faculty & Staff (:count)', ['count' => $staffCount]), __('Internal staff only')],
                            'custom' => [__('Custom Numbers'), __('Manual list of numbers')],
                        ] as $value => [$label, $hint])
                            <label class="flex items-center gap-3 p-3 rounded-lg border border-border cursor-pointer hover:bg-slate-50" :class="{ 'border-primary bg-primary/5': target === @js($value) }">
                                <input type="radio" name="target" value="{{ $value }}" x-model="target" class="text-primary">
                                <span>
                                    <span class="block font-semibold text-xs text-ink">{{ $label }}</span>
                                    <span class="block text-2xs text-muted">{{ $hint }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div x-show="target === 'class'" x-cloak x-transition:enter.opacity.duration.150ms>
                    <label for="class_id" class="form-label required">{{ __('Class') }}</label>
                    <select name="class_id" id="class_id" class="form-select w-full">
                        <option value="">{{ __('— Select class —') }}</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>
                                {{ $class->label() }} ({{ trans_choice(':count section|:count sections', $class->sections->count()) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <fieldset x-show="target === 'sections'" x-cloak x-transition:enter.opacity.duration.150ms>
                    <legend class="form-label required">{{ __('Sections') }}</legend>
                    <div class="mt-1 max-h-72 space-y-3 overflow-y-auto rounded-lg border border-border p-3">
                        @forelse ($classes as $class)
                            @if ($class->sections->isNotEmpty())
                                <div>
                                    <p class="text-2xs font-semibold uppercase tracking-wide text-muted">{{ $class->label() }}</p>
                                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                                        @foreach ($class->sections as $section)
                                            <label class="flex items-center gap-1.5 text-xs text-ink">
                                                <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked(in_array($section->id, $selectedSections, true)) class="rounded border-slate-300">
                                                {{ __('Section :name', ['name' => $section->name]) }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @empty
                            <p class="text-xs text-muted">{{ __('No classes yet.') }}</p>
                        @endforelse
                    </div>
                </fieldset>

                <div x-show="target === 'custom'" x-cloak x-transition:enter.opacity.duration.150ms>
                    <label for="custom_numbers" class="form-label required">{{ __('Mobile Numbers (Comma or Newline Separated)') }}</label>
                    <textarea name="custom_numbers" id="custom_numbers" rows="3" class="form-input w-full font-mono text-xs" placeholder="9841000000, 9800000000">{{ old('custom_numbers') }}</textarea>
                    <p class="text-2xs text-muted mt-1">{{ __('Accepts standard 10-digit Nepali mobile numbers.') }}</p>
                </div>
            @else
                <input type="hidden" name="target" value="sections">
                <fieldset>
                    <legend class="form-label required">{{ __('Guardians of') }}</legend>
                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-2 rounded-lg border border-border p-3">
                        @foreach ($ownSections as $section)
                            <label class="flex items-center gap-1.5 text-sm text-ink">
                                <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked($ownSections->count() === 1 || in_array($section->id, $selectedSections, true)) class="rounded border-slate-300">
                                {{ $section->label() }}
                            </label>
                        @endforeach
                    </div>
                    <p class="text-2xs text-muted mt-1">{{ __('Each student\'s primary guardian gets the SMS.') }}</p>
                </fieldset>
            @endif

            <div>
                <label for="purpose" class="form-label required">{{ __('Message Purpose / Category') }}</label>
                <select name="purpose" id="purpose" class="form-select w-full">
                    <option value="emergency" @selected(old('purpose') === 'emergency')>🚨 {{ __('Emergency Alert (Weather / Closure / Urgent)') }}</option>
                    <option value="announcement" @selected(old('purpose', 'announcement') === 'announcement')>📢 {{ __('General School Announcement') }}</option>
                    <option value="fee_due" @selected(old('purpose') === 'fee_due')>💰 {{ __('Fee Reminder') }}</option>
                    <option value="custom" @selected(old('purpose') === 'custom')>✉️ {{ __('Other Notice') }}</option>
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="message" class="form-label required mb-0">{{ __('SMS Text Content') }}</label>
                    <div class="flex items-center gap-1.5 text-2xs">
                        <button type="button" @click="setTemplate('closure')" class="text-primary hover:underline">{{ __('Closure') }}</button> ·
                        <button type="button" @click="setTemplate('meeting')" class="text-primary hover:underline">{{ __('PTM') }}</button> ·
                        <button type="button" @click="setTemplate('holiday')" class="text-primary hover:underline">{{ __('Holiday') }}</button>
                    </div>
                </div>
                <textarea name="message" id="message" rows="4" maxlength="500" x-model="message" class="form-input w-full" placeholder="{{ __('Type your SMS message here...') }}" aria-describedby="message-count" required></textarea>
                <div class="flex flex-wrap items-start justify-between gap-2 text-2xs text-muted mt-1">
                    <span x-show="sms.gsm">{{ __('Plain text (GSM-7): 160 characters fit in one SMS, 153 per part when longer.') }}</span>
                    <span x-show="! sms.gsm" x-cloak class="text-amber-700">{{ __('Nepali or special characters (Unicode): 70 characters fit in one SMS, 67 per part when longer.') }}</span>
                    <span id="message-count" class="font-mono font-medium" :class="{ 'text-amber-600': sms.parts > 1 }" aria-live="polite">
                        <span x-text="sms.length"></span>/<span x-text="sms.limit"></span> ·
                        <span x-text="sms.parts"></span> {{ __('SMS per recipient') }}
                    </span>
                </div>
            </div>

            <p class="text-2xs text-muted">
                {{ __('Each number gets one copy, even if it belongs to the guardian of several students.') }}
                {!! __('Broadcast SMS left today: <span class="font-semibold text-ink">:left</span> of :limit.', ['left' => e(number_format($broadcastsLeft)), 'limit' => e(number_format($dailyLimit))]) !!}
                {{ __('The next step shows how many numbers will get the message and the SMS credits it uses, before anything is sent.') }}
            </p>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                @if ($fullAccess)
                    <a href="{{ route('admin.messaging.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                @endif
                <button type="submit" class="btn btn-primary" @disabled(! $gatewayReady)>
                    <x-heroicon-o-eye class="size-4" aria-hidden="true" />
                    <span>{{ __('Review recipients and credits') }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection
