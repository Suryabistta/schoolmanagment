@extends('layouts.admin')

@section('title', __('Fee & Gateway Settings'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Settings')]]" />
@endsection

@php
    $toggle = 'relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition-colors duration-150 peer-checked:bg-brand peer-focus-visible:ring-2 peer-focus-visible:ring-link/40 peer-focus-visible:ring-offset-2 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform after:duration-150 peer-checked:after:translate-x-5';
@endphp

@section('content')
    <x-admin.page-header :title="__('Fee & Gateway Settings')" :description="__('Billing rules, late fines, approvals and online payment gateways.')" />

    @if ($testModeGateways)
        <div role="alert" class="mb-6 max-w-3xl rounded-(--radius-control) border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <strong class="block font-semibold">{{ __('TEST MODE: :gateways', ['gateways' => implode(' '.__('and').' ', $testModeGateways)]) }}</strong>
            <span class="mt-1 block">{{ __('Sandbox sends payments to the gateway\'s test system: no real money is collected.') }}</span>
            @if ($testPaymentsAllowed)
                <span class="mt-1 block">{{ __('On this (non-live) site test payments still run; their receipts are marked TEST and are left out of every collection total.') }}</span>
            @else
                <span class="mt-1 block">{{ __('On the live site parents cannot pay online through :gateways until you switch it to Production with your real merchant credentials; the pay page asks them to pay at the school office.', ['gateways' => implode(' '.__('or').' ', $testModeGateways)]) }}</span>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('admin.fees.settings.update') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            {{-- Billing and fines --}}
            <section class="card p-5 sm:p-6" aria-labelledby="h-policy">
                <h2 id="h-policy" class="form-section-title">{{ __('Billing & Fine Rules') }}</h2>
                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="fees_due_day" class="form-label required">{{ __('Default BS Due Day of Month') }}</label>
                        <input type="number" id="fees_due_day" name="fees_due_day" value="{{ old('fees_due_day', $dueDay) }}" class="form-input w-32 tabular-nums" min="1" max="28" required>
                        <p class="form-help">{{ __('The BS day of month (1–28) when monthly invoices fall due.') }}</p>
                        @error('fees_due_day') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fees_late_fine" class="form-label">{{ __('Flat Late Fine (Rs)') }}</label>
                        <input type="text" id="fees_late_fine" name="fees_late_fine" value="{{ old('fees_late_fine', $lateFine) }}" class="form-input tabular-nums" placeholder="0.00">
                        <p class="form-help">{{ __('Flat fine charged once per overdue invoice.') }}</p>
                        @error('fees_late_fine') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_fine_grace_days" class="form-label required">{{ __('Grace Period (Days)') }}</label>
                        <input type="number" id="fees_fine_grace_days" name="fees_fine_grace_days" value="{{ old('fees_fine_grace_days', $graceDays) }}" class="form-input tabular-nums" min="0" max="90" required>
                        <p class="form-help">{{ __('Days after the due date before late fine applies.') }}</p>
                        @error('fees_fine_grace_days') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset class="mt-6 space-y-4 border-t border-line-soft pt-5">
                    <legend class="sr-only">{{ __('Receipts that wait for a school admin\'s approval') }}</legend>
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" name="fees_bank_requires_approval" value="1" @checked(old('fees_bank_requires_approval', $bankRequiresApproval)) class="mt-0.5 size-4 shrink-0 accent-brand">
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ __('Bank deposits require admin approval') }}</span>
                            <span class="block text-xs text-muted">{{ __('When enabled, bank payments entered by an accountant remain pending until approved by a school admin.') }}</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" name="fees_cheque_requires_approval" value="1" @checked(old('fees_cheque_requires_approval', $chequeRequiresApproval)) class="mt-0.5 size-4 shrink-0 accent-brand">
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ __('Cheque receipts need admin approval') }}</span>
                            <span class="block text-xs text-muted">{{ __('A cheque can bounce: cheques entered by an accountant stay pending, and do not count, until a school admin approves them.') }}</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" name="fees_qr_requires_approval" value="1" @checked(old('fees_qr_requires_approval', $qrRequiresApproval)) class="mt-0.5 size-4 shrink-0 accent-brand">
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ __('QR / wallet receipts need admin approval') }}</span>
                            <span class="block text-xs text-muted">{{ __('QR / wallet payments entered by an accountant stay pending until a school admin has checked them in the merchant account.') }}</span>
                        </span>
                    </label>
                </fieldset>
            </section>

            {{-- Receipts, online minimum, library fine --}}
            <section class="card p-5 sm:p-6" aria-labelledby="h-receipts-online">
                <h2 id="h-receipts-online" class="form-section-title">{{ __('Receipts, Online Payments & Library Fines') }}</h2>
                <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="fees_receipt_paper" class="form-label">{{ __('Receipt paper') }}</label>
                        <select id="fees_receipt_paper" name="fees_receipt_paper" class="form-select">
                            @foreach ($papers as $value => $label)
                                <option value="{{ $value }}" @selected(old('fees_receipt_paper', $receiptPaper) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="form-help">{{ __('The school\'s default. A collector who picks another paper on a receipt\'s print page keeps that choice for their own printer.') }}</p>
                        @error('fees_receipt_paper') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="fees_online_minimum" class="form-label">{{ __('Least amount parents may pay online (Rs)') }}</label>
                        <input type="text" id="fees_online_minimum" name="fees_online_minimum" value="{{ old('fees_online_minimum', $onlineMinimum) }}" class="form-input tabular-nums sm:max-w-xs" inputmode="decimal" placeholder="{{ __('Oldest month\'s due') }}">
                        <p class="form-help">{{ __('Empty: the oldest unpaid month\'s due. Never more than what is owed.') }}</p>
                        @error('fees_online_minimum') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_library_fine_per_day" class="form-label">{{ __('Library overdue fine per day (Rs)') }}</label>
                        <input type="text" id="fees_library_fine_per_day" name="fees_library_fine_per_day" value="{{ old('fees_library_fine_per_day', $libraryFinePerDay) }}" class="form-input tabular-nums" inputmode="decimal">
                        <p class="form-help">{{ __('Charged when a student returns a book late; it is added to the student\'s fee dues.') }}</p>
                        @error('fees_library_fine_per_day') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_library_fine_maximum" class="form-label">{{ __('Largest library fine for one book (Rs)') }}</label>
                        <input type="text" id="fees_library_fine_maximum" name="fees_library_fine_maximum" value="{{ old('fees_library_fine_maximum', $libraryFineMaximum) }}" class="form-input tabular-nums" inputmode="decimal" placeholder="500.00">
                        <p class="form-help">{{ __('A late return is never fined more than this (empty: :amount). Library fines are not paid from a student\'s advance automatically; they wait for the counter.', ['amount' => \App\Services\Fees\Money::format(\App\Services\Fees\FeeSettings::DEFAULT_LIBRARY_FINE_MAXIMUM)]) }}</p>
                        @error('fees_library_fine_maximum') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- eSewa --}}
            <section class="card p-5 sm:p-6" aria-labelledby="h-esewa" x-data="{ enabled: {{ old('fees_esewa_enabled', $esewaEnabled) ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="h-esewa" class="form-section-title">eSewa ePay v2</h2>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-muted">
                        <span x-text="enabled ? @js(__('On')) : @js(__('Off'))">{{ old('fees_esewa_enabled', $esewaEnabled) ? __('On') : __('Off') }}</span>
                        <input type="checkbox" name="fees_esewa_enabled" value="1" x-model="enabled" class="peer sr-only" aria-labelledby="h-esewa">
                        <span class="{{ $toggle }}" aria-hidden="true"></span>
                    </label>
                </div>

                <div x-show="enabled" x-transition:enter.opacity.duration.150ms class="mt-5 space-y-5 border-t border-line-soft pt-5">
                    <fieldset>
                        <legend class="form-label">{{ __('Environment Mode') }}</legend>
                        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink">
                            <label class="inline-flex cursor-pointer items-center gap-2">
                                <input type="radio" name="fees_esewa_mode" value="sandbox" @checked(old('fees_esewa_mode', $esewaMode) === 'sandbox') class="size-4 accent-brand">
                                <span>{{ __('Sandbox / Test (no real money)') }}</span>
                            </label>
                            <label class="inline-flex cursor-pointer items-center gap-2">
                                <input type="radio" name="fees_esewa_mode" value="production" @checked(old('fees_esewa_mode', $esewaMode) === 'production') class="size-4 accent-brand">
                                <span>{{ __('Production / Live') }}</span>
                            </label>
                        </div>
                    </fieldset>

                    <div>
                        <label for="fees_esewa_merchant_code" class="form-label">{{ __('eSewa Product / Merchant Code') }}</label>
                        <input type="text" id="fees_esewa_merchant_code" name="fees_esewa_merchant_code" value="{{ old('fees_esewa_merchant_code', $esewaMerchantCode) }}" class="form-input font-mono" autocomplete="off">
                        <p class="form-help">{{ __('The product code from the school\'s own eSewa merchant agreement. Payments go to whichever merchant is entered here.') }}</p>
                        @error('fees_esewa_merchant_code') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fees_esewa_secret_key" class="form-label">{{ __('eSewa Secret Key') }}</label>
                        <input type="password" id="fees_esewa_secret_key" name="fees_esewa_secret_key" class="form-input font-mono" placeholder="{{ $hasEsewaSecret ? '•••••••••••••••• '.__('(Leave blank to keep existing)') : __('Enter your eSewa secret key') }}">
                        <p class="form-help">{{ __('Stored securely with AES-256 encryption. Never exposed in responses.') }}</p>
                        @error('fees_esewa_secret_key') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Khalti --}}
            <section class="card p-5 sm:p-6" aria-labelledby="h-khalti" x-data="{ enabled: {{ old('fees_khalti_enabled', $khaltiEnabled) ? 'true' : 'false' }} }">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="h-khalti" class="form-section-title">Khalti KPG-2</h2>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-muted">
                        <span x-text="enabled ? @js(__('On')) : @js(__('Off'))">{{ old('fees_khalti_enabled', $khaltiEnabled) ? __('On') : __('Off') }}</span>
                        <input type="checkbox" name="fees_khalti_enabled" value="1" x-model="enabled" class="peer sr-only" aria-labelledby="h-khalti">
                        <span class="{{ $toggle }}" aria-hidden="true"></span>
                    </label>
                </div>

                <div x-show="enabled" x-transition:enter.opacity.duration.150ms class="mt-5 space-y-5 border-t border-line-soft pt-5">
                    <fieldset>
                        <legend class="form-label">{{ __('Environment Mode') }}</legend>
                        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink">
                            <label class="inline-flex cursor-pointer items-center gap-2">
                                <input type="radio" name="fees_khalti_mode" value="sandbox" @checked(old('fees_khalti_mode', $khaltiMode) === 'sandbox') class="size-4 accent-brand">
                                <span>{{ __('Sandbox / Test (no real money)') }}</span>
                            </label>
                            <label class="inline-flex cursor-pointer items-center gap-2">
                                <input type="radio" name="fees_khalti_mode" value="production" @checked(old('fees_khalti_mode', $khaltiMode) === 'production') class="size-4 accent-brand">
                                <span>{{ __('Production / Live') }}</span>
                            </label>
                        </div>
                    </fieldset>

                    <div>
                        <label for="fees_khalti_secret_key" class="form-label">{{ __('Khalti Live / Secret Key') }}</label>
                        <input type="password" id="fees_khalti_secret_key" name="fees_khalti_secret_key" class="form-input font-mono" placeholder="{{ $hasKhaltiSecret ? '•••••••••••••••• '.__('(Leave blank to keep existing)') : 'live_secret_key_...' }}">
                        <p class="form-help">{{ __('Encrypted using app key. Never exposed in plain text.') }}</p>
                        @error('fees_khalti_secret_key') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Re-authentication for gateway credentials --}}
            <section class="card p-5 sm:p-6" aria-labelledby="h-confirm">
                <h2 id="h-confirm" class="form-section-title">{{ __('Confirm it\'s you') }}</h2>
                <p class="form-section-help">{{ __('Required only when you change a gateway\'s mode, merchant code or secret key.') }}</p>
                <div class="mt-5 sm:max-w-sm">
                    <label for="current_password" class="form-label">{{ __('Your current password') }}</label>
                    <input type="password" id="current_password" name="current_password" class="form-input" autocomplete="current-password">
                    @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <x-admin.form-actions :cancel="route('admin.fees.index')" :submit="__('Save Fee Settings')" />
    </form>
@endsection
