@extends('layouts.admin')

@section('title', __('Fee & Gateway Settings'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Settings')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Fee & Gateway Settings')" :description="__('Configure monthly invoice billing rules, late fines, bank approvals, and digital payment gateways (eSewa, Khalti).')" />
    @include('admin.fees._nav')

    @if ($testModeGateways)
        <div role="alert" class="mb-6 max-w-2xl rounded-(--radius-control) border-2 border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <strong class="block font-extrabold uppercase tracking-wider">{{ __('TEST MODE: :gateways', ['gateways' => implode(' '.__('and').' ', $testModeGateways)]) }}</strong>
            <span class="block mt-1">{{ __('Sandbox sends payments to the gateway\'s test system: no real money is collected.') }}</span>
            @if ($testPaymentsAllowed)
                <span class="block mt-1">{{ __('On this (non-live) site test payments still run; their receipts are marked TEST and are left out of every collection total.') }}</span>
            @else
                <span class="block mt-1">{{ __('On the live site parents cannot pay online through :gateways until you switch it to Production with your real merchant credentials; the pay page asks them to pay at the school office.', ['gateways' => implode(' '.__('or').' ', $testModeGateways)]) }}</span>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('admin.fees.settings.update') }}" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        {{-- General Fee Policies --}}
        <section class="panel p-5 sm:p-6" aria-labelledby="h-policy">
            <h2 id="h-policy" class="font-semibold text-ink mb-4">{{ __('Billing & Fine Rules') }}</h2>
            <div class="space-y-4">
                <div>
                    <label for="fees_due_day" class="form-label">{{ __('Default BS Due Day of Month') }} <span class="text-red-500">*</span></label>
                    <input type="number" id="fees_due_day" name="fees_due_day" value="{{ old('fees_due_day', $dueDay) }}" class="form-input w-32" min="1" max="28" required>
                    <p class="mt-1 text-xs text-muted">{{ __('The BS day of month (1–28) when monthly invoices fall due.') }}</p>
                    @error('fees_due_day') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="fees_late_fine" class="form-label">{{ __('Flat Late Fine (Rs)') }}</label>
                        <input type="text" id="fees_late_fine" name="fees_late_fine" value="{{ old('fees_late_fine', $lateFine) }}" class="form-input" placeholder="0.00">
                        <p class="mt-1 text-xs text-muted">{{ __('Flat fine charged once per overdue invoice.') }}</p>
                        @error('fees_late_fine') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_fine_grace_days" class="form-label">{{ __('Grace Period (Days)') }} <span class="text-red-500">*</span></label>
                        <input type="number" id="fees_fine_grace_days" name="fees_fine_grace_days" value="{{ old('fees_fine_grace_days', $graceDays) }}" class="form-input" min="0" max="90" required>
                        <p class="mt-1 text-xs text-muted">{{ __('Days after the due date before late fine applies.') }}</p>
                        @error('fees_fine_grace_days') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset class="pt-2 space-y-3">
                    <legend class="sr-only">{{ __('Receipts that wait for a school admin\'s approval') }}</legend>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="fees_bank_requires_approval" value="1" @checked(old('fees_bank_requires_approval', $bankRequiresApproval)) class="mt-0.5 rounded border-line text-brand">
                        <span class="text-xs">
                            <strong class="block text-ink font-medium">{{ __('Bank deposits require admin approval') }}</strong>
                            <span class="text-muted">{{ __('When enabled, bank payments entered by an accountant remain pending until approved by a school admin.') }}</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="fees_cheque_requires_approval" value="1" @checked(old('fees_cheque_requires_approval', $chequeRequiresApproval)) class="mt-0.5 rounded border-line text-brand">
                        <span class="text-xs">
                            <strong class="block text-ink font-medium">{{ __('Cheque receipts need admin approval') }}</strong>
                            <span class="text-muted">{{ __('A cheque can bounce: cheques entered by an accountant stay pending, and do not count, until a school admin approves them.') }}</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="fees_qr_requires_approval" value="1" @checked(old('fees_qr_requires_approval', $qrRequiresApproval)) class="mt-0.5 rounded border-line text-brand">
                        <span class="text-xs">
                            <strong class="block text-ink font-medium">{{ __('QR / wallet receipts need admin approval') }}</strong>
                            <span class="text-muted">{{ __('QR / wallet payments entered by an accountant stay pending until a school admin has checked them in the merchant account.') }}</span>
                        </span>
                    </label>
                </fieldset>
            </div>
        </section>

        {{-- Receipts, online minimum, library fine --}}
        <section class="panel p-5 sm:p-6" aria-labelledby="h-receipts-online">
            <h2 id="h-receipts-online" class="font-semibold text-ink mb-4">{{ __('Receipts, Online Payments & Library Fines') }}</h2>
            <div class="space-y-4">
                <div>
                    <label for="fees_receipt_paper" class="form-label">{{ __('Receipt paper') }}</label>
                    <select id="fees_receipt_paper" name="fees_receipt_paper" class="form-input w-auto">
                        @foreach ($papers as $value => $label)
                            <option value="{{ $value }}" @selected(old('fees_receipt_paper', $receiptPaper) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-muted">{{ __('The school\'s default. A collector who picks another paper on a receipt\'s print page keeps that choice for their own printer.') }}</p>
                    @error('fees_receipt_paper') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="fees_online_minimum" class="form-label">{{ __('Least amount parents may pay online (Rs)') }}</label>
                        <input type="text" id="fees_online_minimum" name="fees_online_minimum" value="{{ old('fees_online_minimum', $onlineMinimum) }}" class="form-input" inputmode="decimal" placeholder="{{ __('Oldest month\'s due') }}">
                        <p class="mt-1 text-xs text-muted">{{ __('Empty: the oldest unpaid month\'s due. Never more than what is owed.') }}</p>
                        @error('fees_online_minimum') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_library_fine_per_day" class="form-label">{{ __('Library overdue fine per day (Rs)') }}</label>
                        <input type="text" id="fees_library_fine_per_day" name="fees_library_fine_per_day" value="{{ old('fees_library_fine_per_day', $libraryFinePerDay) }}" class="form-input" inputmode="decimal">
                        <p class="mt-1 text-xs text-muted">{{ __('Charged when a student returns a book late; it is added to the student\'s fee dues.') }}</p>
                        @error('fees_library_fine_per_day') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_library_fine_maximum" class="form-label">{{ __('Largest library fine for one book (Rs)') }}</label>
                        <input type="text" id="fees_library_fine_maximum" name="fees_library_fine_maximum" value="{{ old('fees_library_fine_maximum', $libraryFineMaximum) }}" class="form-input" inputmode="decimal" placeholder="500.00">
                        <p class="mt-1 text-xs text-muted">{{ __('A late return is never fined more than this (empty: :amount). Library fines are not paid from a student\'s advance automatically; they wait for the counter.', ['amount' => \App\Services\Fees\Money::format(\App\Services\Fees\FeeSettings::DEFAULT_LIBRARY_FINE_MAXIMUM)]) }}</p>
                        @error('fees_library_fine_maximum') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- eSewa Configuration --}}
        <section class="panel p-5 sm:p-6" aria-labelledby="h-esewa" x-data="{ enabled: {{ old('fees_esewa_enabled', $esewaEnabled) ? 'true' : 'false' }} }">
            <div class="flex items-center justify-between mb-4">
                <h2 id="h-esewa" class="font-semibold text-ink flex items-center gap-2">
                    <span>eSewa ePay v2</span>
                </h2>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" name="fees_esewa_enabled" value="1" x-model="enabled" class="sr-only peer">
                    <div class="h-6 w-11 rounded-full bg-slate-200 peer peer-checked:bg-brand peer-focus:outline-none after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                </label>
            </div>

            <div x-show="enabled" x-transition:enter.opacity.duration.150ms class="space-y-4 pt-2 border-t border-line">
                <div>
                    <label class="form-label">{{ __('Environment Mode') }}</label>
                    <div class="flex items-center gap-4">
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_esewa_mode" value="sandbox" @checked(old('fees_esewa_mode', $esewaMode) === 'sandbox') class="text-brand">
                            <span>{{ __('Sandbox / Test (no real money)') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_esewa_mode" value="production" @checked(old('fees_esewa_mode', $esewaMode) === 'production') class="text-brand">
                            <span>{{ __('Production / Live') }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="fees_esewa_merchant_code" class="form-label">{{ __('eSewa Product / Merchant Code') }}</label>
                    <input type="text" id="fees_esewa_merchant_code" name="fees_esewa_merchant_code" value="{{ old('fees_esewa_merchant_code', $esewaMerchantCode) }}" class="form-input font-mono" autocomplete="off">
                    <p class="mt-1 text-xs text-muted">{{ __('The product code from the school\'s own eSewa merchant agreement. Payments go to whichever merchant is entered here.') }}</p>
                    @error('fees_esewa_merchant_code') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="fees_esewa_secret_key" class="form-label">{{ __('eSewa Secret Key') }}</label>
                    <input type="password" id="fees_esewa_secret_key" name="fees_esewa_secret_key" class="form-input font-mono" placeholder="{{ $hasEsewaSecret ? '•••••••••••••••• '.__('(Leave blank to keep existing)') : __('Enter your eSewa secret key') }}">
                    <p class="mt-1 text-xs text-muted">{{ __('Stored securely with AES-256 encryption. Never exposed in responses.') }}</p>
                    @error('fees_esewa_secret_key') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Khalti Configuration --}}
        <section class="panel p-5 sm:p-6" aria-labelledby="h-khalti" x-data="{ enabled: {{ old('fees_khalti_enabled', $khaltiEnabled) ? 'true' : 'false' }} }">
            <div class="flex items-center justify-between mb-4">
                <h2 id="h-khalti" class="font-semibold text-ink flex items-center gap-2">
                    <span>Khalti KPG-2</span>
                </h2>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" name="fees_khalti_enabled" value="1" x-model="enabled" class="sr-only peer">
                    <div class="h-6 w-11 rounded-full bg-slate-200 peer peer-checked:bg-brand peer-focus:outline-none after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-full peer-checked:after:border-white"></div>
                </label>
            </div>

            <div x-show="enabled" x-transition:enter.opacity.duration.150ms class="space-y-4 pt-2 border-t border-line">
                <div>
                    <label class="form-label">{{ __('Environment Mode') }}</label>
                    <div class="flex items-center gap-4">
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_khalti_mode" value="sandbox" @checked(old('fees_khalti_mode', $khaltiMode) === 'sandbox') class="text-brand">
                            <span>{{ __('Sandbox / Test (no real money)') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_khalti_mode" value="production" @checked(old('fees_khalti_mode', $khaltiMode) === 'production') class="text-brand">
                            <span>{{ __('Production / Live') }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="fees_khalti_secret_key" class="form-label">{{ __('Khalti Live / Secret Key') }}</label>
                    <input type="password" id="fees_khalti_secret_key" name="fees_khalti_secret_key" class="form-input font-mono" placeholder="{{ $hasKhaltiSecret ? '•••••••••••••••• '.__('(Leave blank to keep existing)') : 'live_secret_key_...' }}">
                    <p class="mt-1 text-xs text-muted">{{ __('Encrypted using app key. Never exposed in plain text.') }}</p>
                    @error('fees_khalti_secret_key') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        {{-- Re-authentication for gateway credentials --}}
        <section class="panel p-5 sm:p-6" aria-labelledby="h-confirm">
            <h2 id="h-confirm" class="font-semibold text-ink mb-1">{{ __('Confirm it\'s you') }}</h2>
            <p class="text-xs text-muted mb-4">{{ __('Required only when you change a gateway\'s mode, merchant code or secret key.') }}</p>
            <label for="current_password" class="form-label">{{ __('Your current password') }}</label>
            <input type="password" id="current_password" name="current_password" class="form-input" autocomplete="current-password">
            @error('current_password') <p class="form-error">{{ $message }}</p> @enderror
        </section>

        <div class="flex justify-end gap-3 pt-2">
            <button type="submit" class="btn btn-primary py-2.5 px-6">{{ __('Save Fee Settings') }}</button>
        </div>
    </form>
@endsection
