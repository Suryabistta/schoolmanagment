@extends('layouts.admin')

@section('title', __('Send SMS'))
@section('breadcrumbs')
    <x-admin.crumbs :items="$fullAccess
        ? [['label' => __('SMS & Alerts'), 'url' => route('admin.messaging.index')], ['label' => __('Send SMS')]]
        : [['label' => __('Send SMS')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Send SMS')" :description="$fullAccess ? __('Text parents or staff. You see the number of recipients and the credits before anything is sent.') : __('Send an SMS to the guardians of the sections where you are the class teacher.')" />

    <div class="max-w-3xl">
        @if (! $gatewayReady)
            <div class="mb-6 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <p class="font-medium">{{ __('No SMS gateway is configured, so no SMS can be sent.') }}</p>
                @if ($fullAccess)
                    <p class="mt-1">{!! __('Add your Sparrow SMS or Aakash SMS details in <a href=":url" class="font-semibold underline">Gateway settings</a> first.', ['url' => e(route('admin.messaging.settings'))]) !!}</p>
                @else
                    <p class="mt-1">{{ __('Ask a school admin to set up the SMS gateway.') }}</p>
                @endif
            </div>
        @elseif ($testMode)
            <div class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                {{ __('Test mode: messages are recorded in the log but not sent to any phone.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.messaging.preview') }}" x-data="{
            saving: false,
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
        }" @submit="saving = true">
            @csrf
            @php($selectedSections = array_map('intval', (array) old('section_ids', [])))

            <div class="card space-y-6 p-5 sm:p-6">
                @if ($fullAccess)
                    <fieldset>
                        <legend class="form-label required">{{ __('Select Recipient Target') }}</legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ([
                                'all_guardians' => [__('All Parents / Guardians'), __('Whole school broadcast')],
                                'class' => [__('A whole class'), __('Guardians in every section of one class')],
                                'sections' => [__('Selected sections'), __('Guardians of one or more sections')],
                                'all_staff' => [__('Faculty & Staff (:count)', ['count' => $staffCount]), __('Internal staff only')],
                                'custom' => [__('Custom numbers'), __('Manual list of numbers')],
                            ] as $value => [$label, $hint])
                                <label class="flex cursor-pointer items-start gap-3 rounded-(--radius-control) border border-line p-3 transition-colors duration-150 hover:bg-surface has-checked:border-brand has-checked:bg-brand-50">
                                    <input type="radio" name="target" value="{{ $value }}" x-model="target" class="mt-0.5 size-4 border-slate-300 text-brand focus:ring-link/30">
                                    <span>
                                        <span class="block text-sm font-medium text-ink">{{ $label }}</span>
                                        <span class="block text-xs text-muted">{{ $hint }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('target')<p class="form-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <div x-show="target === 'class'" x-cloak x-transition:enter.opacity.duration.150ms>
                        <label for="class_id" class="form-label required">{{ __('Class') }}</label>
                        <select name="class_id" id="class_id" class="form-select w-full" @error('class_id') aria-invalid="true" @enderror>
                            <option value="">{{ __('— Select class —') }}</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>
                                    {{ $class->label() }} ({{ trans_choice(':count section|:count sections', $class->sections->count()) }})
                                </option>
                            @endforeach
                        </select>
                        @error('class_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <fieldset x-show="target === 'sections'" x-cloak x-transition:enter.opacity.duration.150ms>
                        <legend class="form-label required">{{ __('Sections') }}</legend>
                        <div class="max-h-72 space-y-4 overflow-y-auto rounded-(--radius-control) border border-line p-4">
                            @forelse ($classes as $class)
                                @if ($class->sections->isNotEmpty())
                                    <div>
                                        <p class="text-xs font-medium text-muted">{{ $class->label() }}</p>
                                        <div class="mt-1.5 flex flex-wrap gap-x-5 gap-y-2">
                                            @foreach ($class->sections as $section)
                                                <label class="flex items-center gap-2 text-sm text-ink">
                                                    <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked(in_array($section->id, $selectedSections, true)) class="size-4 rounded border-slate-300 text-brand focus:ring-link/30">
                                                    {{ __('Section :name', ['name' => $section->name]) }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <p class="text-sm text-muted">{{ __('No classes yet.') }}</p>
                            @endforelse
                        </div>
                        @error('section_ids')<p class="form-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <div x-show="target === 'custom'" x-cloak x-transition:enter.opacity.duration.150ms>
                        <label for="custom_numbers" class="form-label required">{{ __('Mobile numbers') }}</label>
                        <textarea name="custom_numbers" id="custom_numbers" rows="3" class="form-textarea tabular-nums" placeholder="9841000000, 9800000000" @error('custom_numbers') aria-invalid="true" @enderror>{{ old('custom_numbers') }}</textarea>
                        <p class="form-help">{{ __('Accepts standard 10-digit Nepali mobile numbers.') }} {{ __('Separate them with commas or new lines.') }}</p>
                        @error('custom_numbers')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                @else
                    <input type="hidden" name="target" value="sections">
                    <fieldset>
                        <legend class="form-label required">{{ __('Guardians of') }}</legend>
                        <div class="flex flex-wrap gap-x-5 gap-y-2 rounded-(--radius-control) border border-line p-4">
                            @foreach ($ownSections as $section)
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked($ownSections->count() === 1 || in_array($section->id, $selectedSections, true)) class="size-4 rounded border-slate-300 text-brand focus:ring-link/30">
                                    {{ $section->label() }}
                                </label>
                            @endforeach
                        </div>
                        <p class="form-help">{{ __('Each student\'s primary guardian gets the SMS.') }}</p>
                        @error('section_ids')<p class="form-error">{{ $message }}</p>@enderror
                    </fieldset>
                @endif

                <div>
                    <label for="purpose" class="form-label required">{{ __('Purpose') }}</label>
                    <select name="purpose" id="purpose" class="form-select w-full">
                        <option value="emergency" @selected(old('purpose') === 'emergency')>{{ __('Emergency Alert (Weather / Closure / Urgent)') }}</option>
                        <option value="announcement" @selected(old('purpose', 'announcement') === 'announcement')>{{ __('General School Announcement') }}</option>
                        <option value="fee_due" @selected(old('purpose') === 'fee_due')>{{ __('Fee Reminder') }}</option>
                        <option value="custom" @selected(old('purpose') === 'custom')>{{ __('Other Notice') }}</option>
                    </select>
                    @error('purpose')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <div class="mb-1.5 flex flex-wrap items-end justify-between gap-x-4 gap-y-1">
                        <label for="message" class="form-label required mb-0">{{ __('Message') }}</label>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            <span class="text-muted">{{ __('Templates:') }}</span>
                            <button type="button" @click="setTemplate('closure')" class="link-action text-xs">{{ __('Closure') }}</button>
                            <button type="button" @click="setTemplate('meeting')" class="link-action text-xs">{{ __('PTM') }}</button>
                            <button type="button" @click="setTemplate('holiday')" class="link-action text-xs">{{ __('Holiday') }}</button>
                        </div>
                    </div>
                    <textarea name="message" id="message" rows="4" maxlength="500" x-model="message" class="form-textarea" placeholder="{{ __('Type your SMS message here...') }}" aria-describedby="message-count" required @error('message') aria-invalid="true" @enderror></textarea>
                    <div class="mt-1.5 flex flex-wrap items-start justify-between gap-x-4 gap-y-1 text-xs text-muted">
                        <span x-show="sms.gsm">{{ __('Plain text (GSM-7): 160 characters fit in one SMS, 153 per part when longer.') }}</span>
                        <span x-show="! sms.gsm" x-cloak class="text-amber-800">{{ __('Nepali or special characters (Unicode): 70 characters fit in one SMS, 67 per part when longer.') }}</span>
                        <span id="message-count" class="shrink-0 font-medium tabular-nums" :class="{ 'text-amber-800': sms.parts > 1 }" aria-live="polite">
                            <span x-text="sms.length"></span>/<span x-text="sms.limit"></span> ·
                            <span x-text="sms.parts"></span> {{ __('SMS per recipient') }}
                        </span>
                    </div>
                    @error('message')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                <p class="border-t border-line-soft pt-5 text-xs text-muted">
                    {{ __('Each number gets one copy, even if it belongs to the guardian of several students.') }}
                    {!! __('Broadcast SMS left today: <span class="font-semibold text-ink">:left</span> of :limit.', ['left' => e(number_format($broadcastsLeft)), 'limit' => e(number_format($dailyLimit))]) !!}
                    {{ __('The next step shows how many numbers will get the message and the SMS credits it uses, before anything is sent.') }}
                </p>
            </div>

            {{-- Same bar as x-admin.form-actions, which cannot disable its button while no gateway is set up. --}}
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" @disabled(! $gatewayReady) :disabled="saving || {{ $gatewayReady ? 'false' : 'true' }}">
                    <x-heroicon-o-eye class="size-4" aria-hidden="true" /> {{ __('Review recipients and credits') }}
                </button>
                <a href="{{ $fullAccess ? route('admin.messaging.index') : route('admin.dashboard') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
