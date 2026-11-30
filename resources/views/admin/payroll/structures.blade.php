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
    <x-admin.page-header :title="__('Staff Salary Structures')" :description="__('Basic pay, allowances, SSF, tax assessment and bank account for each staff member.')" />

    @if ($staffMembers->isEmpty())
        <x-admin.empty :title="__('No staff members found.')" icon="briefcase" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Staff Member') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Basic Salary') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Allowances') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Est. deductions') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Est. Net Salary') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Bank account') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($staffMembers as $staff)
                @php
                    $st = $structures->get($staff->id);
                    $estimate = $estimates->get($staff->id);
                @endphp
                <tr>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $staff->name }}</span>
                        <span class="block text-xs text-muted">{{ $staff->designation }}@if ($staff->department) · {{ $staff->department }}@endif</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                        @if ($st){{ $rupees($st->basic_salary) }}@else<span class="text-muted">{{ __('Not configured') }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $estimate ? '+ '.$rupees($estimate['total_allowance']) : '—' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        @if ($estimate)
                            <span class="whitespace-nowrap">− {{ $rupees($estimate['total_deduction']) }}</span>
                            <span class="mt-0.5 block text-xs whitespace-nowrap text-muted">
                                @if ($st->ssf_enrolled){{ __('SSF') }} {{ $rupees($estimate['ssf_employee']) }} · @endif
                                {{ __('TDS') }} {{ $rupees($estimate['tds']) }}
                            </span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $estimate ? $rupees($estimate['net_salary']) : '—' }}</td>
                    <td class="px-4 py-3">
                        @if ($st && filled($st->bank_account_no))
                            <span class="text-ink">{{ $st->bank_name }}</span>
                            <span class="block font-mono text-xs text-muted">{{ $st->bank_account_no }}</span>
                        @elseif ($st)
                            <span class="badge badge-warning">{{ __('Not set') }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if ($st && $st->status === 'active')
                            <span class="badge badge-success">{{ __('Active') }}</span>
                        @elseif ($st)
                            <span class="badge badge-neutral">{{ __('On hold') }}</span>
                        @else
                            <span class="badge badge-warning">{{ __('Pending') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3"><a href="{{ route('admin.payroll.structures.edit', $staff) }}" class="link-action whitespace-nowrap">{{ $st ? __('Edit Structure') : __('Set Salary') }}</a></div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <p class="mt-4 text-xs text-muted">{{ __('Estimates use the tax slabs and SSF rates under SSF & tax settings, assuming the same pay every month of the fiscal year.') }}</p>
    @endif
@endsection
