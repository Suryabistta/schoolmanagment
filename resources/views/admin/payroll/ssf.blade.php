@extends('layouts.admin')

@php($rupees = fn (int $paisa) => \App\Services\Fees\Money::format($paisa))
@php($monthQuery = ['year_bs' => $selectedYear, 'month_bs' => $selectedMonth])

@section('title', __('SSF summary'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Payroll'), 'url' => route('admin.payroll.index', $monthQuery)],
        ['label' => __('SSF summary')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('SSF summary: :month :year', ['month' => __($months[$selectedMonth]), 'year' => $selectedYear])" :description="__('Social Security Fund contributions on this month\'s payslips: the employee share deducted from pay and the school\'s share on top.')">
        <a href="{{ route('admin.payroll.index', $monthQuery) }}" class="btn btn-secondary">{{ __('Back to payroll') }}</a>
        @if ($rows->isNotEmpty())
            <a href="{{ route('admin.payroll.ssf', [...$monthQuery, 'export' => 1]) }}" class="btn btn-secondary">
                <x-heroicon-o-arrow-down-tray class="size-4 mr-1.5" />
                <span>{{ __('Download CSV') }}</span>
            </a>
        @endif
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.payroll.ssf') }}" class="mb-6 flex flex-wrap items-center gap-3">
        <label for="year_bs" class="sr-only">{{ __('Year (BS)') }}</label>
        <input type="number" name="year_bs" id="year_bs" value="{{ $selectedYear }}" min="2070" max="2100" class="form-input w-28 text-xs font-mono">
        <label for="month_bs" class="sr-only">{{ __('Month') }}</label>
        <select name="month_bs" id="month_bs" class="form-select text-xs">
            @foreach ($months as $number => $name)
                <option value="{{ $number }}" @selected($selectedMonth === $number)>{{ __($name) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Show') }}</button>
    </form>

    @if ($rows->isEmpty())
        <x-admin.empty :title="__('No SSF contributions this month')" icon="building-library">
            {{ __('Payslips of staff enrolled in SSF appear here once payroll is run for the month. Enrol staff on their salary structure.') }}
        </x-admin.empty>
    @else
        <div class="card p-6 overflow-x-auto table-stack relative max-sm:p-0">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                        <th class="py-3 px-4">{{ __('Staff member') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Basic salary') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Employee share') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('School share') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Total') }}</th>
                        <th class="py-3 px-4 text-center">{{ __('Payslip') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($rows as $row)
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-800">{{ $row['name'] ?? '—' }}</div>
                                <div class="text-xs text-muted">{{ $row['designation'] }}</div>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($row['basic']) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($row['employee']) }}</td>
                            <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($row['employer']) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-semibold">{{ $rupees($row['employee'] + $row['employer']) }}</td>
                            <td class="py-3 px-4 text-center text-xs">{{ $row['status'] === 'paid' ? __('Paid') : __('Unpaid') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-border font-semibold">
                        <td class="py-3 px-4">{{ __('Total (:count staff)', ['count' => $rows->count()]) }}</td>
                        <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($totals['basic']) }}</td>
                        <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($totals['employee']) }}</td>
                        <td class="py-3 px-4 text-right font-mono text-xs">{{ $rupees($totals['employer']) }}</td>
                        <td class="py-3 px-4 text-right font-mono">{{ $rupees($totals['employee'] + $totals['employer']) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
@endsection
