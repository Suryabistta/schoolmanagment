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
    <x-admin.page-header :title="__('Configure Salary Structure')" :description="__('Set basic pay, allowances and statutory deductions for :name (:designation).', ['name' => $staff->name, 'designation' => $staff->designation])" />

    <form method="POST" action="{{ route('admin.payroll.structures.update', $staff) }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')

        <div class="card divide-y divide-line-soft">
            <section class="p-5 sm:p-6" aria-labelledby="h-basic">
                <h2 id="h-basic" class="form-section-title">{{ __('1. Basic Earnings') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="basic_salary" class="form-label required">{{ __('Basic Monthly Salary (NPR)') }}</label>
                        <input type="number" step="0.01" min="0" name="basic_salary" id="basic_salary" value="{{ old('basic_salary', $structure->basic_salary) }}" class="form-input text-base font-semibold tabular-nums" required @error('basic_salary') aria-invalid="true" @enderror>
                        @error('basic_salary')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="status" class="form-label required">{{ __('Status') }}</label>
                        <select name="status" id="status" class="form-select w-full" required>
                            <option value="active" {{ old('status', $structure->status) === 'active' ? 'selected' : '' }}>{{ __('Active Structure') }}</option>
                            <option value="inactive" {{ old('status', $structure->status) === 'inactive' ? 'selected' : '' }}>{{ __('Inactive / On Hold') }}</option>
                        </select>
                        @error('status')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="h-allowances">
                <h2 id="h-allowances" class="form-section-title">{{ __('2. Monthly Allowances') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-3">
                    @foreach (['dearness_allowance' => __('Dearness Allowance'), 'hra_allowance' => __('House Rent (HRA)'), 'other_allowance' => __('Other Allowance')] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input type="number" step="0.01" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $structure->{$field}) }}" class="form-input tabular-nums" @error($field) aria-invalid="true" @enderror>
                            @error($field)<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="h-deductions">
                <h2 id="h-deductions" class="form-section-title">{{ __('3. Standard Monthly Deductions') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    @foreach (['pf_deduction' => __('Provident Fund (PF)'), 'cit_deduction' => __('Citizen Inv. Trust (CIT)')] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                            <input type="number" step="0.01" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ old($field, $structure->{$field}) }}" class="form-input tabular-nums" @error($field) aria-invalid="true" @enderror>
                            @error($field)<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="space-y-5 p-5 sm:p-6" aria-labelledby="h-ssf">
                <h2 id="h-ssf" class="form-section-title">{{ __('4. SSF and income tax') }}</h2>
                <x-admin.checkbox name="ssf_enrolled" :checked="$structure->ssf_enrolled" :label="__('Enrolled in the Social Security Fund (SSF)')"
                    :help="__('Employee pays :employee% of basic salary (deducted); the school adds :employer% on top. Rates are set under SSF & tax settings.', ['employee' => $percent($ssfRates['employee']), 'employer' => $percent($ssfRates['employer'])])" />
                <div class="sm:max-w-sm">
                    <label for="tax_assessment" class="form-label required">{{ __('Tax assessment') }}</label>
                    <select name="tax_assessment" id="tax_assessment" class="form-select w-full" required>
                        <option value="single" @selected(old('tax_assessment', $structure->tax_assessment) === 'single')>{{ __('Single (individual)') }}</option>
                        <option value="couple" @selected(old('tax_assessment', $structure->tax_assessment) === 'couple')>{{ __('Couple (married, joint assessment)') }}</option>
                    </select>
                    @error('tax_assessment')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <p class="form-help">{{ __('Income tax (TDS) is worked out every month from the tax slabs for this assessment. A single payslip can be adjusted from the payroll list.') }}</p>
            </section>

            <section class="p-5 sm:p-6" aria-labelledby="h-bank">
                <h2 id="h-bank" class="form-section-title">{{ __('5. Salary bank account') }}</h2>
                <p class="form-section-help">{{ __('Used for the monthly bank sheet. Changes are kept in the activity log.') }}</p>
                <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="bank_name" class="form-label">{{ __('Bank and branch') }}</label>
                        <input type="text" name="bank_name" id="bank_name" maxlength="100" value="{{ old('bank_name', $structure->bank_name) }}" class="form-input" placeholder="{{ __('e.g. Nabil Bank, New Road') }}" @error('bank_name') aria-invalid="true" @enderror>
                        @error('bank_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="bank_account_no" class="form-label">{{ __('Account number') }}</label>
                        <input type="text" name="bank_account_no" id="bank_account_no" maxlength="50" value="{{ old('bank_account_no', $structure->bank_account_no) }}" class="form-input font-mono" autocomplete="off" @error('bank_account_no') aria-invalid="true" @enderror>
                        @error('bank_account_no')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>
        </div>

        <x-admin.form-actions :cancel="route('admin.payroll.structures')" :submit="__('Save Structure')" />
    </form>
@endsection
