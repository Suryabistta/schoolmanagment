@extends('layouts.admin')

@php($rupees = fn ($amount) => \App\Services\Fees\Money::rupees($amount))
@php($backToMonth = route('admin.payroll.index', ['year_bs' => $payroll->year_bs, 'month_bs' => $payroll->month_bs]))

@section('title', __('Edit payslip: :name', ['name' => $payroll->staff?->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll'), 'url' => $backToMonth],
        ['label' => __('Edit payslip')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit payslip')" :description="__(':name · :month :year BS · unpaid', ['name' => $payroll->staff?->name, 'month' => __($monthName), 'year' => $payroll->year_bs])" />

    <form method="POST" action="{{ route('admin.payroll.update', $payroll) }}" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"
          x-data="{ overrideTds: @js((bool) old('override_tds', $payroll->tdsOverridden())), saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        <div class="min-w-0">
            <div class="card divide-y divide-line-soft">
                <section class="p-5 sm:p-6" aria-labelledby="h-allowances">
                    <h2 id="h-allowances" class="form-section-title">{{ __('Allowances this month') }}</h2>
                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                        @foreach (['dearness_allowance' => __('Dearness allowance'), 'hra_allowance' => __('House rent (HRA)'), 'other_allowance' => __('Other allowance')] as $field => $label)
                            <div>
                                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                                <input type="number" step="0.01" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $payroll->{$field}) }}" class="form-input tabular-nums" @error($field) aria-invalid="true" @enderror>
                                @error($field)<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="p-5 sm:p-6" aria-labelledby="h-deductions">
                    <h2 id="h-deductions" class="form-section-title">{{ __('Deductions this month') }}</h2>
                    <p class="form-section-help">{{ __('Other deduction: for example an advance being recovered or unpaid leave. Say what it is in the notes.') }}</p>
                    <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                        @foreach (['pf_deduction' => __('Provident Fund (PF)'), 'cit_deduction' => __('Citizen Inv. Trust (CIT)'), 'other_deduction' => __('Other deduction')] as $field => $label)
                            <div>
                                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                                <input type="number" step="0.01" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $payroll->{$field}) }}" class="form-input tabular-nums" @error($field) aria-invalid="true" @enderror>
                                @error($field)<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="p-5 sm:p-6" aria-labelledby="h-tds">
                    <h2 id="h-tds" class="form-section-title">{{ __('Income tax (TDS)') }}</h2>
                    <p class="form-section-help">{{ __('Worked out from the tax slabs: :amount a month. It is worked out again from the amounts above when you save.', ['amount' => $rupees($payroll->tds_computed)]) }}</p>
                    <input type="hidden" name="override_tds" value="0">
                    <label class="mt-4 flex cursor-pointer items-center gap-3 text-sm font-medium text-ink">
                        <input type="checkbox" name="override_tds" value="1" x-model="overrideTds" class="size-4 accent-brand">
                        {{ __('Use a different TDS amount for this payslip') }}
                    </label>
                    <div x-show="overrideTds" x-cloak x-transition:enter.opacity.duration.150ms class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <label for="tds" class="form-label">{{ __('TDS amount') }}</label>
                            <input type="number" step="0.01" min="0" name="tds" id="tds" value="{{ old('tds', $payroll->tds) }}" class="form-input tabular-nums" @error('tds') aria-invalid="true" @enderror>
                            @error('tds')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="tds_override_reason" class="form-label">{{ __('Reason (kept in the activity log)') }}</label>
                            <input type="text" name="tds_override_reason" id="tds_override_reason" maxlength="255" value="{{ old('tds_override_reason', $payroll->tds_override_reason) }}" class="form-input" placeholder="{{ __('e.g. Life insurance premium deduction; Dashain allowance month') }}" @error('tds_override_reason') aria-invalid="true" @enderror>
                            @error('tds_override_reason')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="p-5 sm:p-6">
                    <label for="notes" class="form-label">{{ __('Notes') }}</label>
                    <textarea name="notes" id="notes" rows="2" maxlength="500" class="form-input" @error('notes') aria-invalid="true" @enderror>{{ old('notes', $payroll->notes) }}</textarea>
                    @error('notes')<p class="form-error">{{ $message }}</p>@enderror
                </section>
            </div>

            <x-admin.form-actions :cancel="$backToMonth" :submit="__('Save payslip')" />
        </div>

        <aside class="card p-5" aria-labelledby="h-fixed">
            <h2 id="h-fixed" class="card-title">{{ __('Fixed on this payslip') }}</h2>
            <dl class="mt-3 divide-y divide-line-soft text-sm">
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Basic salary') }}</dt><dd class="tabular-nums text-ink">{{ $rupees($payroll->basic_salary) }}</dd></div>
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('Tax assessment') }}</dt><dd class="text-ink">{{ $payroll->tax_assessment === 'couple' ? __('Couple') : __('Single') }}</dd></div>
                @if ($payroll->ssf_enrolled)
                    <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('SSF, employee share') }}</dt><dd class="tabular-nums text-ink">{{ $rupees($payroll->ssf_employee) }}</dd></div>
                    <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('SSF, school share') }}</dt><dd class="tabular-nums text-ink">{{ $rupees($payroll->ssf_employer) }}</dd></div>
                @else
                    <div class="flex justify-between gap-3 py-2.5"><dt class="text-muted">{{ __('SSF') }}</dt><dd class="text-ink">{{ __('Not enrolled') }}</dd></div>
                @endif
                <div class="flex justify-between gap-3 py-2.5 font-semibold"><dt class="text-ink">{{ __('Net pay now') }}</dt><dd class="tabular-nums text-ink">{{ $rupees($payroll->net_salary) }}</dd></div>
            </dl>
            <p class="mt-3 text-xs text-muted">{{ __('Basic salary, SSF and tax assessment come from the salary structure. To change them, edit the structure and regenerate the month.') }}</p>
        </aside>
    </form>
@endsection
