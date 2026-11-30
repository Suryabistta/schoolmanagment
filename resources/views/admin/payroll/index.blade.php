@extends('layouts.admin')

@php($rupees = fn ($amount) => \App\Services\Fees\Money::rupees($amount))
@php($monthQuery = ['year_bs' => $selectedYear, 'month_bs' => $selectedMonth])

@section('title', __('Payroll'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Payroll')">
        <x-slot:more>
            <a href="{{ route('admin.payroll.ssf', $monthQuery) }}" class="menu-item"><x-heroicon-o-building-library class="size-4" aria-hidden="true" /> {{ __('SSF summary') }}</a>
            @if ($stats['unpaid_count'] > 0)
                <a href="{{ route('admin.payroll.bank-sheet.export', $monthQuery) }}" class="menu-item"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Bank sheet (CSV)') }}</a>
            @endif
            @if ($payrolls->isNotEmpty())
                <form method="POST" action="{{ route('admin.payroll.regenerate') }}" data-confirm="{{ __('Rebuild every unpaid payslip for this month from the current salary structures? Edits and TDS overrides on unpaid payslips will be replaced. Paid payslips are not touched.') }}">
                    @csrf
                    <input type="hidden" name="year_bs" value="{{ $selectedYear }}">
                    <input type="hidden" name="month_bs" value="{{ $selectedMonth }}">
                    <button type="submit" class="menu-item"><x-heroicon-o-arrow-path class="size-4" aria-hidden="true" /> {{ __('Regenerate unpaid') }}</button>
                </form>
            @endif
        </x-slot:more>
        <form method="POST" action="{{ route('admin.payroll.generate') }}" data-confirm="{{ __('Generate monthly payslips for all active staff for this month?') }}">
            @csrf
            <input type="hidden" name="year_bs" value="{{ $selectedYear }}">
            <input type="hidden" name="month_bs" value="{{ $selectedMonth }}">
            <button type="submit" class="btn btn-primary"><x-heroicon-o-bolt class="size-4" aria-hidden="true" /> {{ __('Run Payroll for :month :year', ['month' => __($months[$selectedMonth]), 'year' => $selectedYear]) }}</button>
        </form>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.payroll.index') }}" class="toolbar">
        <label for="month_bs" class="sr-only">{{ __('Month') }}</label>
        <select name="month_bs" id="month_bs" class="form-select">
            @foreach ($months as $mNum => $mName)
                <option value="{{ $mNum }}" {{ $selectedMonth == $mNum ? 'selected' : '' }}>{{ __($mName) }}</option>
            @endforeach
        </select>
        <label for="year_bs" class="sr-only">{{ __('Year (BS)') }}</label>
        <select name="year_bs" id="year_bs" class="form-select tabular-nums">
            @foreach ($years as $y)
                <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ __(':year BS', ['year' => $y]) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Show') }}</button>
    </form>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Total Disbursed (Paid)') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $rupees($stats['total_disbursed']) }}</p>
            <p class="kpi-note">{{ trans_choice(':count payslip|:count payslips', $stats['paid_count'], ['count' => $stats['paid_count']]) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Pending Disbursement') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $rupees($stats['total_pending']) }}</p>
            <p class="kpi-note">{{ trans_choice(':count payslip|:count payslips', $stats['unpaid_count'], ['count' => $stats['unpaid_count']]) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('TDS this month') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $rupees($stats['total_tds']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('SSF this month (31%)') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $rupees($stats['total_ssf']) }}</p>
            <p class="kpi-note"><a href="{{ route('admin.payroll.ssf', $monthQuery) }}" class="text-link hover:underline">{{ __('SSF summary') }}</a></p>
        </div>
    </div>

    @if ($payrolls->isEmpty())
        <x-admin.empty :title="__('No payroll generated for :month :year.', ['month' => __($months[$selectedMonth]), 'year' => $selectedYear])" icon="credit-card">
            {{ __('Click "Run Payroll" to generate payslips according to staff salary structures.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Staff Member') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Basic Salary') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Allowances') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Deductions') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Net Payable') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($payrolls as $p)
                <tr>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $p->staff?->name ?? '—' }}</span>
                        <span class="block text-xs text-muted">{{ $p->staff?->designation }}@if ($p->staff?->department) · {{ $p->staff->department }}@endif</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($p->basic_salary) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">+ {{ $rupees($p->total_allowance) }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        <span class="whitespace-nowrap">− {{ $rupees($p->total_deduction) }}</span>
                        <span class="mt-0.5 block text-xs whitespace-nowrap text-muted">
                            @if ($p->ssf_enrolled){{ __('SSF') }} {{ $rupees($p->ssf_employee) }} · @endif
                            {{ __('TDS') }} {{ $rupees($p->tds) }}
                            @if ($p->tdsOverridden())
                                <span class="font-medium text-amber-700" title="{{ $p->tds_override_reason }}">({{ __('adjusted') }})</span>
                            @endif
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $rupees($p->net_salary) }}</td>
                    <td class="px-4 py-3">
                        @if ($p->isPaid())
                            <span class="badge badge-success">{{ __('Paid') }}</span>
                        @else
                            <span class="badge badge-warning">{{ __('Unpaid') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-3 whitespace-nowrap">
                            <a href="{{ route('admin.payroll.payslip', $p) }}" target="_blank" class="link-action">{{ __('Payslip') }}</a>
                            @unless ($p->isPaid())
                                <a href="{{ route('admin.payroll.edit', $p) }}" class="link-action">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('admin.payroll.pay', $p) }}" data-confirm="{{ __('Confirm salary payment?') }}">
                                    @csrf
                                    <button type="submit" class="link-action">{{ __('Mark Paid') }}</button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <p class="mt-4 text-xs text-muted">{{ __('Paid payslips are locked. Unpaid ones can be edited one by one, or regenerated together from the current salary structures.') }}</p>
    @endif
@endsection
