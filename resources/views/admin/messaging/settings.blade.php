@extends('layouts.admin')

@section('title', __('SMS Gateway Settings'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('SMS & Alerts'), 'url' => route('admin.messaging.index')],
        ['label' => __('Settings')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Nepal SMS Gateway Settings')" :description="__('Configure API credentials for Sparrow SMS, Aakash SMS, and automated trigger alerts.')">
        <a href="{{ route('admin.messaging.index') }}" class="btn btn-secondary">{{ __('Back to SMS') }}</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800 border border-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="max-w-2xl" x-data="{ gateway: @js(old('sms_gateway', $activeGateway)) }">
        <form method="POST" action="{{ route('admin.messaging.settings.update') }}" class="card p-6 space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="sms_gateway" class="form-label required">{{ __('Default SMS Provider') }}</label>
                <select name="sms_gateway" id="sms_gateway" x-model="gateway" class="form-select w-full" required>
                    <option value="mock">{{ __('None / test mode (no real SMS sent)') }}</option>
                    <option value="sparrow">Sparrow SMS (api.sparrowsms.com)</option>
                    <option value="aakash">Aakash SMS (aakashsms.com)</option>
                </select>
                <p class="text-2xs text-muted mt-1">{{ __('Select your approved Nepali telecommunication SMS gateway.') }}</p>
            </div>

            {{-- Sparrow SMS Settings --}}
            <div x-show="gateway === 'sparrow'" x-cloak x-transition:enter.opacity.duration.150ms class="p-4 rounded-lg bg-slate-50 border border-border space-y-4">
                <h3 class="text-xs font-bold text-ink uppercase tracking-wider">{{ __('Sparrow SMS Credentials') }}</h3>
                <div>
                    <label for="sparrow_token" class="form-label">
                        {{ __('API Token') }}
                        @if ($hasSparrowToken)
                            <span class="ml-1 inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-2xs font-semibold text-emerald-700 border border-emerald-200">{{ __('Saved') }}</span>
                        @endif
                    </label>
                    <input type="password" name="sparrow_token" id="sparrow_token" autocomplete="new-password" placeholder="{{ $hasSparrowToken ? '•••••••••••••••• '.__('(leave blank to keep the saved token)') : 'v2_xxxxxxxxxxxxxxxxxxxxxx' }}" class="form-input w-full font-mono text-xs">
                    <p class="text-2xs text-muted mt-1">{{ __('Stored encrypted and never shown again. Enter a new token only to replace it.') }}</p>
                </div>
                <div>
                    <label for="sparrow_identity" class="form-label">{{ __('Sender Identity / From') }}</label>
                    <input type="text" name="sparrow_identity" id="sparrow_identity" value="{{ old('sparrow_identity', $sparrowIdentity) }}" placeholder="TheAlert / SchoolName" class="form-input w-full font-mono text-xs">
                </div>
            </div>

            {{-- Aakash SMS Settings --}}
            <div x-show="gateway === 'aakash'" x-cloak x-transition:enter.opacity.duration.150ms class="p-4 rounded-lg bg-slate-50 border border-border space-y-4">
                <h3 class="text-xs font-bold text-ink uppercase tracking-wider">{{ __('Aakash SMS Credentials') }}</h3>
                <div>
                    <label for="aakash_auth_token" class="form-label">
                        {{ __('Auth Token') }}
                        @if ($hasAakashToken)
                            <span class="ml-1 inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-2xs font-semibold text-emerald-700 border border-emerald-200">{{ __('Saved') }}</span>
                        @endif
                    </label>
                    <input type="password" name="aakash_auth_token" id="aakash_auth_token" autocomplete="new-password" placeholder="{{ $hasAakashToken ? '•••••••••••••••• '.__('(leave blank to keep the saved token)') : 'aakash_token_xxxxxxxx' }}" class="form-input w-full font-mono text-xs">
                    <p class="text-2xs text-muted mt-1">{{ __('Stored encrypted and never shown again. Enter a new token only to replace it.') }}</p>
                </div>
            </div>

            {{-- Automated Event Triggers --}}
            <div class="border-t border-border pt-5 space-y-4">
                <h3 class="text-xs font-bold text-ink uppercase tracking-wider">{{ __('Automated Alerts') }}</h3>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="sms_absence_enabled" value="1" @checked(old('sms_absence_enabled', $absenceAlertEnabled)) class="rounded border-slate-300 mt-1">
                    <div>
                        <div class="font-semibold text-xs text-ink">{{ __('Morning Roll-Call Absence Alert') }}</div>
                        <p class="text-2xs text-muted">{{ __('Automatically sends an instant SMS to the primary guardian when a student is marked Absent during roll call.') }}</p>
                    </div>
                </label>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="sms_fee_due_enabled" value="1" @checked(old('sms_fee_due_enabled', $feeDueAlertEnabled)) class="rounded border-slate-300 mt-1">
                    <div>
                        <div class="font-semibold text-xs text-ink">{{ __('Invoice Due Date Reminders') }}</div>
                        <p class="text-2xs text-muted">{{ __('Sends an SMS to the primary guardian 3 days before an invoice is due and again 7 days after it becomes overdue. Parents with the app also get a free push notification.') }}</p>
                    </div>
                </label>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.messaging.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">
                    <x-heroicon-o-check class="size-4" aria-hidden="true" />
                    <span>{{ __('Save Settings') }}</span>
                </button>
            </div>
        </form>
    </div>
@endsection
