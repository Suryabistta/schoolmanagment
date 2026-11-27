@extends('layouts.admin')

@section('title', 'Compose SMS Broadcast')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'SMS & Alerts', 'url' => route('admin.messaging.index')],
        ['label' => 'Compose SMS']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Compose SMS Broadcast" description="Send instant SMS announcements, notices, or alerts to guardians or faculty.">
        <a href="{{ route('admin.messaging.index') }}" class="btn btn-secondary">Back to SMS overview</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">Please correct the following:</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $gatewayReady)
        <div class="mb-6 max-w-2xl rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <p class="font-semibold">No SMS gateway is configured, so no SMS can be sent.</p>
            <p class="mt-1 text-xs">Add your Sparrow SMS or Aakash SMS details in <a href="{{ route('admin.messaging.settings') }}" class="font-semibold underline">Gateway settings</a> first.</p>
        </div>
    @elseif ($testMode)
        <div class="mb-6 max-w-2xl rounded-lg border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            Test mode: messages are recorded in the log but not sent to any phone.
        </div>
    @endif

    <div class="max-w-2xl" x-data="{
        target: @js(old('target', 'all_guardians')),
        message: @js(old('message', $defaultMessage)),
        get charCount() { return this.message.length; },
        get smsCredits() { return Math.ceil(this.message.length / 160) || 1; },
        setTemplate(t) {
            if (t === 'closure') {
                this.message = @js('Urgent Notice: Due to unexpected weather conditions/bandh, the school will remain closed today. Regular classes resume tomorrow. - '.current_school()?->name);
            } else if (t === 'meeting') {
                this.message = @js('Dear Guardian, you are cordially invited to the Parent-Teacher Meeting on Saturday at 10:00 AM at the school hall. - '.current_school()?->name);
            } else if (t === 'holiday') {
                this.message = @js('Notice: The school will remain closed from tomorrow on the occasion of the upcoming festival holidays. Happy Holidays! - '.current_school()?->name);
            }
        }
    }">
        <form method="POST" action="{{ route('admin.messaging.send') }}" class="card p-6 space-y-6">
            @csrf

            <div>
                <label class="form-label required">Select Recipient Target</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-1">
                    <label class="flex items-center gap-3 p-3 rounded-lg border border-border cursor-pointer hover:bg-slate-50" :class="{ 'border-primary bg-primary/5': target === 'all_guardians' }">
                        <input type="radio" name="target" value="all_guardians" x-model="target" class="text-primary">
                        <div>
                            <div class="font-semibold text-xs text-ink">All Parents / Guardians</div>
                            <div class="text-2xs text-muted">Whole school broadcast</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3 rounded-lg border border-border cursor-pointer hover:bg-slate-50" :class="{ 'border-primary bg-primary/5': target === 'section' }">
                        <input type="radio" name="target" value="section" x-model="target" class="text-primary">
                        <div>
                            <div class="font-semibold text-xs text-ink">Specific Class & Section</div>
                            <div class="text-2xs text-muted">Filtered parents</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3 rounded-lg border border-border cursor-pointer hover:bg-slate-50" :class="{ 'border-primary bg-primary/5': target === 'all_staff' }">
                        <input type="radio" name="target" value="all_staff" x-model="target" class="text-primary">
                        <div>
                            <div class="font-semibold text-xs text-ink">Faculty & Staff ({{ $staffCount }})</div>
                            <div class="text-2xs text-muted">Internal staff only</div>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3 rounded-lg border border-border cursor-pointer hover:bg-slate-50" :class="{ 'border-primary bg-primary/5': target === 'custom' }">
                        <input type="radio" name="target" value="custom" x-model="target" class="text-primary">
                        <div>
                            <div class="font-semibold text-xs text-ink">Custom Numbers</div>
                            <div class="text-2xs text-muted">Manual list of numbers</div>
                        </div>
                    </label>
                </div>
            </div>

            <div x-show="target === 'section'" x-cloak>
                <label for="section_id" class="form-label required">Select Class & Section</label>
                <select name="section_id" id="section_id" class="form-select w-full">
                    <option value="">— Select Section —</option>
                    @foreach ($classes as $c)
                        <optgroup label="{{ $c->name }}">
                            @foreach ($c->sections as $sec)
                                <option value="{{ $sec->id }}" @selected(old('section_id') == $sec->id)>
                                    {{ $c->name }} — Section {{ $sec->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div x-show="target === 'custom'" x-cloak>
                <label for="custom_numbers" class="form-label required">Mobile Numbers (Comma or Newline Separated)</label>
                <textarea name="custom_numbers" id="custom_numbers" rows="3" class="form-input w-full font-mono text-xs" placeholder="9841000000, 9800000000">{{ old('custom_numbers') }}</textarea>
                <p class="text-2xs text-muted mt-1">Accepts standard 10-digit Nepali mobile numbers.</p>
            </div>

            <div>
                <label for="purpose" class="form-label required">Message Purpose / Category</label>
                <select name="purpose" id="purpose" class="form-select w-full">
                    <option value="emergency" @selected(old('purpose') === 'emergency')>🚨 Emergency Alert (Weather / Closure / Urgent)</option>
                    <option value="announcement" @selected(old('purpose', 'announcement') === 'announcement')>📢 General School Announcement</option>
                    <option value="fee_due" @selected(old('purpose') === 'fee_due')>💰 Fee Reminder</option>
                    <option value="custom" @selected(old('purpose') === 'custom')>✉️ Other Notice</option>
                </select>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="message" class="form-label required mb-0">SMS Text Content</label>
                    <div class="flex items-center gap-1.5 text-2xs">
                        <button type="button" @click="setTemplate('closure')" class="text-primary hover:underline">Closure</button> ·
                        <button type="button" @click="setTemplate('meeting')" class="text-primary hover:underline">PTM</button> ·
                        <button type="button" @click="setTemplate('holiday')" class="text-primary hover:underline">Holiday</button>
                    </div>
                </div>
                <textarea name="message" id="message" rows="4" x-model="message" class="form-input w-full" placeholder="Type your SMS message here..." required></textarea>
                <div class="flex items-center justify-between text-2xs text-muted mt-1">
                    <span>Standard GSM 160 characters per credit. Unicode/Nepali supported.</span>
                    <span class="font-mono font-medium" :class="{ 'text-amber-600': charCount > 160 }">
                        <span x-text="charCount"></span> chars (<span x-text="smsCredits"></span> SMS)
                    </span>
                </div>
            </div>

            <p class="text-2xs text-muted">
                Each number gets one copy, even if it belongs to the guardian of several students.
                Broadcast SMS left today: <span class="font-semibold text-ink">{{ number_format($broadcastsLeft) }}</span> of {{ number_format($dailyLimit) }}.
                Messages are sent in the background; follow each one in the delivery log.
            </p>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.messaging.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" @disabled(! $gatewayReady) onclick="return confirm('Are you sure you want to broadcast this SMS message?')">
                    <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
                    <span>Send Broadcast</span>
                </button>
            </div>
        </form>
    </div>
@endsection
