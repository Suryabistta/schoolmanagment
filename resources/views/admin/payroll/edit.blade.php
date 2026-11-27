@extends('layouts.admin')

@php($rupees = fn ($amount) => \App\Services\Fees\Money::rupees($amount))

@section('title', __('Edit payslip: :name', ['name' => $payroll->staff?->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll'), 'url' => route('admin.payroll.index', ['year_bs' => $payroll->year_bs, 'month_bs' => $payroll->month_bs])],
        ['label' => __('Edit payslip')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit payslip')" :description="__(':name · :month :year BS · unpaid', ['name' => $payroll->staff?->name, 'month' => __($monthName), 'year' => $payroll->year_bs])">
        <a href="{{ route('admin.payroll.index', ['year_bs' => $payroll->year_bs, 'month_bs' => $payroll->month_bs]) }}" class="btn btn-secondary">{{ __('Back to payroll') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 max-w-3xl rounded-lg bg-rose-50 p-4 border border-rose-200">
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 max-w-5xl">
        <form method="POST" action="{{ route('admin.payroll.update', $payroll) }}" class="card p-6 space-y-6 lg:col-span-2"
              x-data="{ overrideTds: @js((bool) old('override_tds', $payroll->tdsOverridden())) }">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-emerald-700 mb-3">{{ __('Allowances this month') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach (['dearness_allowance' => __('Dearness allowance'), 'hra_allowance' => __('House rent (HRA)'), 'other_allowance' => __('Other allowance')] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input type="number" step="0.01" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $payroll->{$field}) }}" class="form-input w-full font-mono">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-rose-700 mb-3">{{ __('Deductions this month') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach (['pf_deduction' => __('Provident Fund (PF)'), 'cit_deduction' => __('Citizen Inv. Trust (CIT)'), 'other_deduction' => __('Other deduction')] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input type="number" step="0.01" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $payroll->{$field}) }}" class="form-input w-full font-mono">
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-2xs text-muted">{{ __('Other deduction: for example an advance being recovered or unpaid leave. Say what it is in the notes.') }}</p>
            </div>

            <div class="border-t border-border pt-4 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Income tax (TDS)') }}</h2>
                <p class="text-xs text-muted">
                    {{ __('Worked out from the tax slabs: :amount a month. It is worked out again from the amounts above when you save.', ['amount' => $rupees($payroll->tds_computed)]) }}
                </p>
                <input type="hidden" name="override_tds" value="0">
                <label class="flex items-center gap-2 text-sm font-medium text-ink">
                    <input type="checkbox" name="override_tds" value="1" x-model="overrideTds" class="rounded border-slate-300">
                    {{ __('Use a different TDS amount for this payslip') }}
                </label>
                <div x-show="overrideTds" x-cloak x-transition:enter.opacity.duration.150ms class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="tds" class="form-label">{{ __('TDS amount') }}</label>
                        <input type="number" step="0.01" min="0" name="tds" id="tds" value="{{ old('tds', $payroll->tds) }}" class="form-input w-full font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="tds_override_reason" class="form-label">{{ __('Reason (kept in the activity log)') }}</label>
                        <input type="text" name="tds_override_reason" id="tds_override_reason" maxlength="255" value="{{ old('tds_override_reason', $payroll->tds_override_reason) }}" class="form-input w-full" placeholder="{{ __('e.g. Life insurance premium deduction; Dashain allowance month') }}">
                    </div>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <label for="notes" class="form-label">{{ __('Notes') }}</label>
                <textarea name="notes" id="notes" rows="2" maxlength="500" class="form-input w-full">{{ old('notes', $payroll->notes) }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.payroll.index', ['year_bs' => $payroll->year_bs, 'month_bs' => $payroll->month_bs]) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save payslip') }}</button>
            </div>
        </form>

        <aside class="card p-6 h-fit space-y-3 text-sm">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Fixed on this payslip') }}</h2>
            <dl class="space-y-2">
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Basic salary') }}</dt><dd class="font-mono">{{ $rupees($payroll->basic_salary) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Tax assessment') }}</dt><dd>{{ $payroll->tax_assessment === 'couple' ? __('Couple') : __('Single') }}</dd></div>
                @if ($payroll->ssf_enrolled)
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('SSF, employee share') }}</dt><dd class="font-mono">{{ $rupees($payroll->ssf_employee) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('SSF, school share') }}</dt><dd class="font-mono">{{ $rupees($payroll->ssf_employer) }}</dd></div>
                @else
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('SSF') }}</dt><dd>{{ __('Not enrolled') }}</dd></div>
                @endif
                <div class="flex justify-between gap-3 border-t border-border pt-2 font-semibold"><dt>{{ __('Net pay now') }}</dt><dd class="font-mono">{{ $rupees($payroll->net_salary) }}</dd></div>
            </dl>
            <p class="text-2xs text-muted">{{ __('Basic salary, SSF and tax assessment come from the salary structure. To change them, edit the structure and regenerate the month.') }}</p>
        </aside>
    </div>
@endsection
