@extends('layouts.admin')

@section('title', __('Gateway settings'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('SMS & Alerts'), 'url' => route('admin.messaging.index')],
        ['label' => __('Gateway settings')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Gateway settings')" :description="__('Your SMS provider\'s details, and which alerts go out on their own.')" />

    <form method="POST" action="{{ route('admin.messaging.settings.update') }}" class="max-w-3xl" x-data="{ gateway: @js(old('sms_gateway', $activeGateway)), saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <section class="card" aria-labelledby="provider-heading">
                <div class="space-y-5 p-5 sm:p-6">
                    <h2 id="provider-heading" class="card-title">{{ __('SMS provider') }}</h2>
                    <div>
                        <label for="sms_gateway" class="form-label required">{{ __('Provider') }}</label>
                        <select name="sms_gateway" id="sms_gateway" x-model="gateway" class="form-select w-full" required>
                            <option value="mock">{{ __('None / test mode (no real SMS sent)') }}</option>
                            <option value="sparrow">Sparrow SMS (api.sparrowsms.com)</option>
                            <option value="aakash">Aakash SMS (aakashsms.com)</option>
                        </select>
                        <p class="form-help">{{ __('Select your approved Nepali telecommunication SMS gateway.') }}</p>
                        @error('sms_gateway')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Sparrow SMS --}}
                <div x-show="gateway === 'sparrow'" x-cloak x-transition:enter.opacity.duration.150ms class="space-y-5 border-t border-line-soft p-5 sm:p-6">
                    <div>
                        <h3 class="form-section-title">{{ __('Sparrow SMS') }}</h3>
                        <p class="form-section-help">{{ __('Stored encrypted and never shown again. Enter a new token only to replace it.') }}</p>
                    </div>
                    <div>
                        <label for="sparrow_token" class="form-label">
                            {{ __('API token') }}
                            @if ($hasSparrowToken)<span class="badge badge-success ml-1.5">{{ __('Saved') }}</span>@endif
                        </label>
                        <input type="password" name="sparrow_token" id="sparrow_token" autocomplete="new-password" placeholder="{{ $hasSparrowToken ? '•••••••••••••••• '.__('(leave blank to keep the saved token)') : 'v2_xxxxxxxxxxxxxxxxxxxxxx' }}" class="form-input">
                        @error('sparrow_token')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="sparrow_identity" class="form-label">{{ __('Sender ID') }}</label>
                        <input type="text" name="sparrow_identity" id="sparrow_identity" value="{{ old('sparrow_identity', $sparrowIdentity) }}" placeholder="TheAlert / SchoolName" class="form-input">
                        @error('sparrow_identity')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Aakash SMS --}}
                <div x-show="gateway === 'aakash'" x-cloak x-transition:enter.opacity.duration.150ms class="space-y-5 border-t border-line-soft p-5 sm:p-6">
                    <div>
                        <h3 class="form-section-title">{{ __('Aakash SMS') }}</h3>
                        <p class="form-section-help">{{ __('Stored encrypted and never shown again. Enter a new token only to replace it.') }}</p>
                    </div>
                    <div>
                        <label for="aakash_auth_token" class="form-label">
                            {{ __('Auth token') }}
                            @if ($hasAakashToken)<span class="badge badge-success ml-1.5">{{ __('Saved') }}</span>@endif
                        </label>
                        <input type="password" name="aakash_auth_token" id="aakash_auth_token" autocomplete="new-password" placeholder="{{ $hasAakashToken ? '•••••••••••••••• '.__('(leave blank to keep the saved token)') : 'aakash_token_xxxxxxxx' }}" class="form-input">
                        @error('aakash_auth_token')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="card space-y-5 p-5 sm:p-6" aria-labelledby="alerts-heading">
                <h2 id="alerts-heading" class="card-title">{{ __('Automatic alerts') }}</h2>
                <x-admin.checkbox name="sms_absence_enabled" :checked="$absenceAlertEnabled" :label="__('Absence alert')"
                    :help="__('Automatically sends an instant SMS to the primary guardian when a student is marked Absent during roll call.')" />
                <x-admin.checkbox name="sms_fee_due_enabled" :checked="$feeDueAlertEnabled" :label="__('Fee due reminders')"
                    :help="__('Sends an SMS to the primary guardian 3 days before an invoice is due and again 7 days after it becomes overdue. Parents with the app also get a free push notification.')" />
            </section>
        </div>

        <x-admin.form-actions :cancel="route('admin.messaging.index')" :submit="__('Save settings')" />
    </form>
@endsection
