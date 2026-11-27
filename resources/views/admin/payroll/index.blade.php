@extends('layouts.admin')

@php($rupees = fn ($amount) => \App\Services\Fees\Money::rupees($amount))
@php($monthQuery = ['year_bs' => $selectedYear, 'month_bs' => $selectedMonth])

@section('title', __('Staff Payroll & Payslips'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Staff Payroll & Payslips')" :description="__('Process monthly staff salary disbursement, view payslips, and manage statutory deductions.')">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.payroll.structures') }}" class="btn btn-secondary">
                <x-heroicon-o-adjustments-horizontal class="size-4 mr-1.5" />
                <span>{{ __('Salary Structures') }}</span>
            </a>
            <a href="{{ route('admin.payroll.settings') }}" class="btn btn-secondary">
                <x-heroicon-o-cog-6-tooth class="size-4 mr-1.5" />
                <span>{{ __('SSF & tax settings') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Disbursed (Paid)') }}</p>
            <p class="text-xl font-bold text-emerald-600 mt-1 font-mono">{{ $rupees($stats['total_disbursed']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Pending Disbursement') }}</p>
            <p class="text-xl font-bold text-amber-600 mt-1 font-mono">{{ $rupees($stats['total_pending']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Paid Payslips') }}</p>
            <p class="text-xl font-bold text-slate-800 mt-1">{{ $stats['paid_count'] }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Pending Payslips') }}</p>
            <p class="text-xl font-bold text-slate-800 mt-1">{{ $stats['unpaid_count'] }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('TDS this month') }}</p>
            <p class="text-xl font-bold text-slate-800 mt-1 font-mono">{{ $rupees($stats['total_tds']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('SSF this month (31%)') }}</p>
            <p class="text-xl font-bold text-slate-800 mt-1 font-mono">{{ $rupees($stats['total_ssf']) }}</p>
            <a href="{{ route('admin.payroll.ssf', $monthQuery) }}" class="text-2xs text-primary hover:underline">{{ __('SSF summary') }}</a>
        </div>
    </div>

    <div class="card p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('admin.payroll.index') }}" class="flex flex-wrap items-center gap-3">
                <label for="year_bs" class="sr-only">{{ __('Year (BS)') }}</label>
                <select name="year_bs" id="year_bs" class="form-select text-xs font-mono">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ __(':year BS', ['year' => $y]) }}</option>
                    @endforeach
                </select>

                <label for="month_bs" class="sr-only">{{ __('Month') }}</label>
                <select name="month_bs" id="month_bs" class="form-select text-xs">
                    @foreach ($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $selectedMonth == $mNum ? 'selected' : '' }}>{{ __($mName) }}</option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-secondary">{{ __('Switch Month') }}</button>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                @if ($stats['unpaid_count'] > 0)
                    <a href="{{ route('admin.payroll.bank-sheet.export', $monthQuery) }}" class="btn btn-secondary">
                        <x-heroicon-o-arrow-down-tray class="size-4 mr-1.5" />
                        <span>{{ __('Bank sheet (CSV)') }}</span>
                    </a>
                @endif

                @if ($payrolls->isNotEmpty())
                    <form method="POST" action="{{ route('admin.payroll.regenerate') }}" onsubmit="return confirm(@js(__('Rebuild every unpaid payslip for this month from the current salary structures? Edits and TDS overrides on unpaid payslips will be replaced. Paid payslips are not touched.')))">
                        @csrf
                        <input type="hidden" name="year_bs" value="{{ $selectedYear }}">
                        <input type="hidden" name="month_bs" value="{{ $selectedMonth }}">
                        <button type="submit" class="btn btn-secondary">
                            <x-heroicon-o-arrow-path class="size-4 mr-1.5" />
                            <span>{{ __('Regenerate unpaid') }}</span>
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.payroll.generate') }}" onsubmit="return confirm(@js(__('Generate monthly payslips for all active staff for this month?')))">
                    @csrf
                    <input type="hidden" name="year_bs" value="{{ $selectedYear }}">
                    <input type="hidden" name="month_bs" value="{{ $selectedMonth }}">
                    <button type="submit" class="btn btn-primary">
                        <x-heroicon-o-bolt class="size-4 mr-1.5" />
                        <span>{{ __('Run Payroll for :month :year', ['month' => __($months[$selectedMonth]), 'year' => $selectedYear]) }}</span>
                    </button>
                </form>
            </div>
        </div>

        @if ($payrolls->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-credit-card class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No payroll generated for :month :year.', ['month' => __($months[$selectedMonth]), 'year' => $selectedYear]) }}</p>
                <p class="text-sm mt-1">{{ __('Click "Run Payroll" to generate payslips according to staff salary structures.') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                            <th class="py-3 px-4">{{ __('Staff Member') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Basic Salary') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Allowances') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Deductions') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Net Payable') }}</th>
                            <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($payrolls as $p)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $p->staff?->name ?? '—' }}</div>
                                    <div class="text-xs text-muted">{{ $p->staff?->designation }} ({{ $p->staff?->department }})</div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($p->basic_salary) }}</td>
                                <td class="py-3 px-4 text-right font-mono text-xs text-emerald-700">+ {{ $rupees($p->total_allowance) }}</td>
                                <td class="py-3 px-4 text-right font-mono text-xs text-rose-700">
                                    − {{ $rupees($p->total_deduction) }}
                                    <div class="mt-0.5 text-2xs text-muted">
                                        @if ($p->ssf_enrolled){{ __('SSF') }} {{ $rupees($p->ssf_employee) }} · @endif
                                        {{ __('TDS') }} {{ $rupees($p->tds) }}
                                        @if ($p->tdsOverridden())
                                            <span class="font-semibold text-amber-700" title="{{ $p->tds_override_reason }}">({{ __('adjusted') }})</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-slate-900">{{ $rupees($p->net_salary) }}</td>
                                <td class="py-3 px-4 text-center">
                                    @if ($p->isPaid())
                                        <span class="badge bg-emerald-50 text-emerald-700">{{ __('Paid') }}</span>
                                    @else
                                        <span class="badge bg-amber-50 text-amber-700">{{ __('Unpaid') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('admin.payroll.payslip', $p) }}" target="_blank" class="text-primary hover:underline text-xs font-medium">
                                        {{ __('Payslip') }}
                                    </a>
                                    @unless ($p->isPaid())
                                        <a href="{{ route('admin.payroll.edit', $p) }}" class="text-primary hover:underline text-xs font-medium">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('admin.payroll.pay', $p) }}" class="inline" onsubmit="return confirm(@js(__('Confirm salary payment?')))">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm text-emerald-700 border-emerald-200 hover:bg-emerald-50">
                                                {{ __('Mark Paid') }}
                                            </button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-2xs text-muted">{{ __('Paid payslips are locked. Unpaid ones can be edited one by one, or regenerated together from the current salary structures.') }}</p>
        @endif
    </div>
@endsection
