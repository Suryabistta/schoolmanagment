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
        @if ($rows->isNotEmpty())
            <a href="{{ route('admin.payroll.ssf', [...$monthQuery, 'export' => 1]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Download CSV') }}</a>
        @endif
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.payroll.ssf') }}" class="toolbar">
        <label for="month_bs" class="sr-only">{{ __('Month') }}</label>
        <select name="month_bs" id="month_bs" class="form-select">
            @foreach ($months as $number => $name)
                <option value="{{ $number }}" @selected($selectedMonth === $number)>{{ __($name) }}</option>
            @endforeach
        </select>
        <label for="year_bs" class="sr-only">{{ __('Year (BS)') }}</label>
        <input type="number" name="year_bs" id="year_bs" value="{{ $selectedYear }}" min="2070" max="2100" class="form-input w-24 tabular-nums">
        <button type="submit" class="btn btn-secondary">{{ __('Show') }}</button>
    </form>

    @if ($rows->isEmpty())
        <x-admin.empty :title="__('No SSF contributions this month')" icon="building-library">
            {{ __('Payslips of staff enrolled in SSF appear here once payroll is run for the month. Enrol staff on their salary structure.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Staff member') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Basic salary') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Employee share') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('School share') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Total') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Payslip') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($rows as $row)
                <tr>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $row['name'] ?? '—' }}</span>
                        <span class="block text-xs text-muted">{{ $row['designation'] }}</span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($row['basic']) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($row['employee']) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($row['employer']) }}</td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $rupees($row['employee'] + $row['employer']) }}</td>
                    <td class="px-4 py-3">
                        @if ($row['status'] === 'paid')
                            <span class="badge badge-success">{{ __('Paid') }}</span>
                        @else
                            <span class="badge badge-warning">{{ __('Unpaid') }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            <x-slot:foot>
                <tr class="text-ink">
                    <td class="px-4 py-3">{{ __('Total (:count staff)', ['count' => $rows->count()]) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($totals['basic']) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($totals['employee']) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($totals['employer']) }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $rupees($totals['employee'] + $totals['employer']) }}</td>
                    <td></td>
                </tr>
            </x-slot:foot>
        </x-admin.table>
    @endif
@endsection
