@extends('layouts.admin')

@section('title', 'Fee & Gateway Settings')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Settings']]" />
@endsection

@section('content')
    <x-admin.page-header title="Fee & Gateway Settings" description="Configure monthly invoice billing rules, late fines, bank approvals, and digital payment gateways (eSewa, Khalti)." />
    @include('admin.fees._nav')

    <form method="POST" action="{{ route('admin.fees.settings.update') }}" class="max-w-2xl space-y-6">
        @csrf
        @method('PUT')

        {{-- General Fee Policies --}}
        <section class="panel p-5 sm:p-6" aria-labelledby="h-policy">
            <h2 id="h-policy" class="font-semibold text-ink mb-4">Billing & Fine Rules</h2>
            <div class="space-y-4">
                <div>
                    <label for="fees_due_day" class="form-label">Default BS Due Day of Month <span class="text-red-500">*</span></label>
                    <input type="number" id="fees_due_day" name="fees_due_day" value="{{ old('fees_due_day', $dueDay) }}" class="form-input w-32" min="1" max="28" required>
                    <p class="mt-1 text-xs text-muted">The BS day of month (1–28) when monthly invoices fall due.</p>
                    @error('fees_due_day') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="fees_late_fine" class="form-label">Flat Late Fine (Rs)</label>
                        <input type="text" id="fees_late_fine" name="fees_late_fine" value="{{ old('fees_late_fine', $lateFine) }}" class="form-input" placeholder="0.00">
                        <p class="mt-1 text-xs text-muted">Flat fine charged once per overdue invoice.</p>
                        @error('fees_late_fine') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fees_fine_grace_days" class="form-label">Grace Period (Days) <span class="text-red-500">*</span></label>
                        <input type="number" id="fees_fine_grace_days" name="fees_fine_grace_days" value="{{ old('fees_fine_grace_days', $graceDays) }}" class="form-input" min="0" max="90" required>
                        <p class="mt-1 text-xs text-muted">Days after the due date before late fine applies.</p>
                        @error('fees_fine_grace_days') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="pt-2">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="fees_bank_requires_approval" value="1" @checked(old('fees_bank_requires_approval', $bankRequiresApproval)) class="mt-0.5 rounded border-line text-brand">
                        <span class="text-xs">
                            <strong class="block text-ink font-medium">Bank deposits require admin approval</strong>
                            <span class="text-muted">When enabled, bank payments entered by an accountant remain pending until approved by a school admin.</span>
                        </span>
                    </label>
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

            <div x-show="enabled" class="space-y-4 pt-2 border-t border-line">
                <div>
                    <label class="form-label">Environment Mode</label>
                    <div class="flex items-center gap-4">
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_esewa_mode" value="sandbox" @checked(old('fees_esewa_mode', $esewaMode) === 'sandbox') class="text-brand">
                            <span>Sandbox / Testing (EPAYTEST)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_esewa_mode" value="production" @checked(old('fees_esewa_mode', $esewaMode) === 'production') class="text-brand">
                            <span>Production / Live</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="fees_esewa_merchant_code" class="form-label">eSewa Product / Merchant Code</label>
                    <input type="text" id="fees_esewa_merchant_code" name="fees_esewa_merchant_code" value="{{ old('fees_esewa_merchant_code', $esewaMerchantCode) }}" class="form-input font-mono" placeholder="e.g. EPAYTEST">
                    @error('fees_esewa_merchant_code') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="fees_esewa_secret_key" class="form-label">eSewa Secret Key</label>
                    <input type="password" id="fees_esewa_secret_key" name="fees_esewa_secret_key" class="form-input font-mono" placeholder="{{ $hasEsewaSecret ? '•••••••••••••••• (Leave blank to keep existing)' : 'Enter your eSewa secret key' }}">
                    <p class="mt-1 text-xs text-muted">Stored securely with AES-256 encryption. Never exposed in responses.</p>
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

            <div x-show="enabled" class="space-y-4 pt-2 border-t border-line">
                <div>
                    <label class="form-label">Environment Mode</label>
                    <div class="flex items-center gap-4">
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_khalti_mode" value="sandbox" @checked(old('fees_khalti_mode', $khaltiMode) === 'sandbox') class="text-brand">
                            <span>Sandbox / Testing</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs text-ink cursor-pointer">
                            <input type="radio" name="fees_khalti_mode" value="production" @checked(old('fees_khalti_mode', $khaltiMode) === 'production') class="text-brand">
                            <span>Production / Live</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="fees_khalti_secret_key" class="form-label">Khalti Live / Secret Key</label>
                    <input type="password" id="fees_khalti_secret_key" name="fees_khalti_secret_key" class="form-input font-mono" placeholder="{{ $hasKhaltiSecret ? '•••••••••••••••• (Leave blank to keep existing)' : 'live_secret_key_...' }}">
                    <p class="mt-1 text-xs text-muted">Encrypted using app key. Never exposed in plain text.</p>
                    @error('fees_khalti_secret_key') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <div class="flex justify-end gap-3 pt-2">
            <button type="submit" class="btn btn-primary py-2.5 px-6">Save Fee Settings</button>
        </div>
    </form>
@endsection
