@extends('layouts.admin')

@php($percent = fn (float $value) => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.'))

@section('title', __('Configure Salary: :name', ['name' => $staff->name]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll'), 'url' => route('admin.payroll.index')],
        ['label' => __('Salary Structures'), 'url' => route('admin.payroll.structures')],
        ['label' => $staff->name]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Configure Salary Structure')" :description="__('Set basic pay, allowances and statutory deductions for :name (:designation).', ['name' => $staff->name, 'designation' => $staff->designation])">
        <a href="{{ route('admin.payroll.structures') }}" class="btn btn-secondary">{{ __('Back to Structures') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please fix the following errors:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.payroll.structures.update', $staff) }}" class="card p-6 space-y-6">
            @csrf
            @method('PUT')

            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-muted mb-3">{{ __('1. Basic Earnings') }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="basic_salary" class="form-label required">{{ __('Basic Monthly Salary (NPR)') }}</label>
                        <input type="number" step="0.01" min="0" name="basic_salary" id="basic_salary" value="{{ old('basic_salary', $structure->basic_salary) }}" class="form-input w-full font-mono text-lg font-bold" required>
                    </div>
                    <div>
                        <label for="status" class="form-label required">{{ __('Status') }}</label>
                        <select name="status" id="status" class="form-select w-full" required>
                            <option value="active" {{ old('status', $structure->status) === 'active' ? 'selected' : '' }}>{{ __('Active Structure') }}</option>
                            <option value="inactive" {{ old('status', $structure->status) === 'inactive' ? 'selected' : '' }}>{{ __('Inactive / On Hold') }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-emerald-700 mb-3">{{ __('2. Monthly Allowances') }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="dearness_allowance" class="form-label">{{ __('Dearness Allowance') }}</label>
                        <input type="number" step="0.01" min="0" name="dearness_allowance" id="dearness_allowance" value="{{ old('dearness_allowance', $structure->dearness_allowance) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="hra_allowance" class="form-label">{{ __('House Rent (HRA)') }}</label>
                        <input type="number" step="0.01" min="0" name="hra_allowance" id="hra_allowance" value="{{ old('hra_allowance', $structure->hra_allowance) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="other_allowance" class="form-label">{{ __('Other Allowance') }}</label>
                        <input type="number" step="0.01" min="0" name="other_allowance" id="other_allowance" value="{{ old('other_allowance', $structure->other_allowance) }}" class="form-input w-full font-mono">
                    </div>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-rose-700 mb-3">{{ __('3. Standard Monthly Deductions') }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pf_deduction" class="form-label">{{ __('Provident Fund (PF)') }}</label>
                        <input type="number" step="0.01" min="0" name="pf_deduction" id="pf_deduction" value="{{ old('pf_deduction', $structure->pf_deduction) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="cit_deduction" class="form-label">{{ __('Citizen Inv. Trust (CIT)') }}</label>
                        <input type="number" step="0.01" min="0" name="cit_deduction" id="cit_deduction" value="{{ old('cit_deduction', $structure->cit_deduction) }}" class="form-input w-full font-mono">
                    </div>
                </div>
            </div>

            <div class="border-t border-border pt-4 space-y-4">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('4. SSF and income tax') }}</h4>
                <x-admin.checkbox name="ssf_enrolled" :checked="$structure->ssf_enrolled" :label="__('Enrolled in the Social Security Fund (SSF)')"
                    :help="__('Employee pays :employee% of basic salary (deducted); the school adds :employer% on top. Rates are set under SSF & tax settings.', ['employee' => $percent($ssfRates['employee']), 'employer' => $percent($ssfRates['employer'])])" />
                <div>
                    <label for="tax_assessment" class="form-label required">{{ __('Tax assessment') }}</label>
                    <select name="tax_assessment" id="tax_assessment" class="form-select w-full sm:w-1/2" required>
                        <option value="single" @selected(old('tax_assessment', $structure->tax_assessment) === 'single')>{{ __('Single (individual)') }}</option>
                        <option value="couple" @selected(old('tax_assessment', $structure->tax_assessment) === 'couple')>{{ __('Couple (married, joint assessment)') }}</option>
                    </select>
                    <p class="form-help">{{ __('Income tax (TDS) is worked out every month from the tax slabs for this assessment. A single payslip can be adjusted from the payroll list.') }}</p>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-muted mb-3">{{ __('5. Salary bank account') }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="bank_name" class="form-label">{{ __('Bank and branch') }}</label>
                        <input type="text" name="bank_name" id="bank_name" maxlength="100" value="{{ old('bank_name', $structure->bank_name) }}" class="form-input w-full" placeholder="{{ __('e.g. Nabil Bank, New Road') }}">
                    </div>
                    <div>
                        <label for="bank_account_no" class="form-label">{{ __('Account number') }}</label>
                        <input type="text" name="bank_account_no" id="bank_account_no" maxlength="50" value="{{ old('bank_account_no', $structure->bank_account_no) }}" class="form-input w-full font-mono" autocomplete="off">
                    </div>
                </div>
                <p class="form-help">{{ __('Used for the monthly bank sheet. Changes are kept in the activity log.') }}</p>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.payroll.structures') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save Structure') }}</button>
            </div>
        </form>
    </div>
@endsection
