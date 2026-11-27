@extends('layouts.admin')

@php
    $rupees = fn ($amount) => \App\Services\Fees\Money::rupees($amount);
@endphp

@section('title', __('Staff Salary Structures'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll'), 'url' => route('admin.payroll.index')],
        ['label' => __('Salary Structures')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Staff Salary Structures')" :description="__('Set basic pay, allowances, PF/CIT, SSF enrolment, tax assessment and bank account per staff member. SSF and TDS are worked out when payroll runs.')">
        <a href="{{ route('admin.payroll.index') }}" class="btn btn-secondary">{{ __('Back to Payroll') }}</a>
    </x-admin.page-header>

    <div class="card p-6 table-stack relative max-sm:p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                        <th class="py-3 px-4">{{ __('Staff Member') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Basic Salary') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Allowances') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Est. deductions') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Est. Net Salary') }}</th>
                        <th class="py-3 px-4">{{ __('Bank account') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($staffMembers as $staff)
                        @php
                            $st = $structures->get($staff->id);
                            $estimate = $estimates->get($staff->id);
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-800">{{ $staff->name }}</div>
                                <div class="text-xs text-muted">{{ $staff->designation }} ({{ $staff->department }})</div>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs">
                                {{ $st ? $rupees($st->basic_salary) : __('Not configured') }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs text-emerald-700">
                                {{ $estimate ? '+ '.$rupees($estimate['total_allowance']) : '—' }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs text-rose-700">
                                @if ($estimate)
                                    − {{ $rupees($estimate['total_deduction']) }}
                                    <div class="mt-0.5 text-2xs text-muted">
                                        @if ($st->ssf_enrolled){{ __('SSF') }} {{ $rupees($estimate['ssf_employee']) }} · @endif
                                        {{ __('TDS') }} {{ $rupees($estimate['tds']) }}
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">
                                {{ $estimate ? $rupees($estimate['net_salary']) : '—' }}
                            </td>
                            <td class="py-3 px-4 text-xs">
                                @if ($st && filled($st->bank_account_no))
                                    <span class="text-slate-700">{{ $st->bank_name }}</span>
                                    <span class="block font-mono text-muted">{{ $st->bank_account_no }}</span>
                                @elseif ($st)
                                    <span class="text-amber-700">{{ __('Not set') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($st && $st->status === 'active')
                                    <span class="badge bg-emerald-50 text-emerald-700">{{ __('Active') }}</span>
                                @elseif ($st)
                                    <span class="badge bg-slate-100 text-slate-600">{{ __('On hold') }}</span>
                                @else
                                    <span class="badge bg-slate-100 text-slate-600">{{ __('Pending') }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('admin.payroll.structures.edit', $staff) }}" class="btn btn-secondary btn-sm">
                                    {{ $st ? __('Edit Structure') : __('Set Salary') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-muted">{{ __('No staff members found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-2xs text-muted">{{ __('Estimates use the tax slabs and SSF rates under SSF & tax settings, assuming the same pay every month of the fiscal year.') }}</p>
    </div>
@endsection
