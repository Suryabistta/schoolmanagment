@extends('layouts.admin')

@section('title', 'Configure Salary: ' . $staff->name)
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Payroll', 'url' => route('admin.payroll.index')],
        ['label' => 'Salary Structures', 'url' => route('admin.payroll.structures')],
        ['label' => $staff->name]
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Configure Salary Structure" description="Set basic pay, allowances and statutory deductions for {{ $staff->name }} ({{ $staff->designation }}).">
        <a href="{{ route('admin.payroll.structures') }}" class="btn btn-secondary">Back to Structures</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">Please fix the following errors:</h3>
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
                <h4 class="text-xs font-semibold uppercase tracking-wider text-muted mb-3">1. Basic Earnings</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="basic_salary" class="form-label required">Basic Monthly Salary (NPR)</label>
                        <input type="number" step="0.01" name="basic_salary" id="basic_salary" value="{{ old('basic_salary', $structure->basic_salary) }}" class="form-input w-full font-mono text-lg font-bold" required>
                    </div>
                    <div>
                        <label for="status" class="form-label required">Status</label>
                        <select name="status" id="status" class="form-select w-full" required>
                            <option value="active" {{ old('status', $structure->status) === 'active' ? 'selected' : '' }}>Active Structure</option>
                            <option value="inactive" {{ old('status', $structure->status) === 'inactive' ? 'selected' : '' }}>Inactive / On Hold</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-emerald-700 mb-3">2. Monthly Allowances</h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="dearness_allowance" class="form-label">Dearness Allowance</label>
                        <input type="number" step="0.01" name="dearness_allowance" id="dearness_allowance" value="{{ old('dearness_allowance', $structure->dearness_allowance) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="hra_allowance" class="form-label">House Rent (HRA)</label>
                        <input type="number" step="0.01" name="hra_allowance" id="hra_allowance" value="{{ old('hra_allowance', $structure->hra_allowance) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="other_allowance" class="form-label">Other Allowance</label>
                        <input type="number" step="0.01" name="other_allowance" id="other_allowance" value="{{ old('other_allowance', $structure->other_allowance) }}" class="form-input w-full font-mono">
                    </div>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-rose-700 mb-3">3. Standard Monthly Deductions</h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="pf_deduction" class="form-label">Provident Fund (PF)</label>
                        <input type="number" step="0.01" name="pf_deduction" id="pf_deduction" value="{{ old('pf_deduction', $structure->pf_deduction) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="cit_deduction" class="form-label">Citizen Inv. Trust (CIT)</label>
                        <input type="number" step="0.01" name="cit_deduction" id="cit_deduction" value="{{ old('cit_deduction', $structure->cit_deduction) }}" class="form-input w-full font-mono">
                    </div>
                    <div>
                        <label for="tax_deduction" class="form-label">Income Tax (TDS)</label>
                        <input type="number" step="0.01" name="tax_deduction" id="tax_deduction" value="{{ old('tax_deduction', $structure->tax_deduction) }}" class="form-input w-full font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.payroll.structures') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Structure</button>
            </div>
        </form>
    </div>
@endsection
