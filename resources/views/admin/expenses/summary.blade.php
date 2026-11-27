@extends('layouts.admin')

@section('title', __('Income & Expense Financial Summary'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Financial Summary')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Income & Expense Summary')" :description="__('Overview of school revenue (fees collected) versus operational expenditures.')">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">{{ __('Back to Expenses') }}</a>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.expenses.summary') }}" class="mb-6 flex flex-wrap items-center gap-2">
        <label for="fiscal_year" class="text-xs text-muted">{{ __('Fiscal year:') }}</label>
        <select id="fiscal_year" name="fiscal_year" class="form-input w-auto text-xs" data-auto-submit>
            @foreach ($fiscalYears as $fy)
                <option value="{{ $fy }}" @selected($fy === $fiscalYear)>{{ $fy }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-secondary btn-sm">{{ __('Show') }}</button></noscript>
        <span class="text-xs text-muted">{{ __(':from to :to (1 Shrawan to the end of Asar)', ['from' => \App\Support\NepaliDate::format($from), 'to' => \App\Support\NepaliDate::format($to)]) }}</span>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="card p-6 border-l-4 border-l-emerald-500">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total Fee Collections (Inflow)') }}</p>
            <p class="text-3xl font-extrabold text-emerald-700 mt-2 font-mono">
                {{ \App\Services\Fees\Money::format($totalIncome) }}
            </p>
            <dl class="mt-2 space-y-0.5 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-muted">{{ __('Fee receipts') }}</dt>
                    <dd class="font-mono text-ink">{{ \App\Services\Fees\Money::format($feeReceipts) }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-muted">{{ __('Refunds') }}</dt>
                    <dd class="font-mono text-rose-700">− {{ \App\Services\Fees\Money::format($refunds) }}</dd>
                </div>
            </dl>
            <p class="text-2xs text-muted mt-1">{{ __('Approved fee receipts in :year (not cancelled, pending, rejected or test), less advance refunded to payers in the year', ['year' => $fiscalYear]) }}</p>
        </div>

        <div class="card p-6 border-l-4 border-l-rose-500">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total Expenses (Outflow)') }}</p>
            <p class="text-3xl font-extrabold text-rose-700 mt-2 font-mono">
                {{ \App\Services\Fees\Money::format($totalExpense) }}
            </p>
            <p class="text-2xs text-muted mt-1">{{ __('Expense vouchers dated in :year (voided vouchers left out)', ['year' => $fiscalYear]) }}</p>
        </div>

        <div class="card p-6 border-l-4 {{ $netBalance >= 0 ? 'border-l-sky-500' : 'border-l-amber-500' }}">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Net Cash Balance (Surplus)') }}</p>
            <p class="text-3xl font-extrabold font-mono mt-2 {{ $netBalance >= 0 ? 'text-sky-700' : 'text-amber-700' }}">
                {{ \App\Services\Fees\Money::format($netBalance) }}
            </p>
            <p class="text-2xs text-muted mt-1">{{ __('Inflow minus outflow') }}</p>
        </div>
    </div>

    <div class="card p-6">
        <h3 class="text-base font-semibold text-slate-800 mb-4">{{ __('Expenditure Breakdown by Category') }}</h3>

        @if ($categoryBreakdown->isEmpty())
            <p class="text-xs text-muted">{{ __('No categorized expenditure data available.') }}</p>
        @else
            <div class="space-y-4">
                @foreach ($categoryBreakdown as $cat)
                    @php
                        $percent = $totalExpense > 0 ? round(($cat['amount'] / $totalExpense) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-slate-800 mb-1">
                            <span>{{ $cat['name'] }}</span>
                            <span class="font-mono">{{ \App\Services\Fees\Money::format($cat['amount']) }} ({{ $percent }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                            <div class="bg-primary h-2 rounded-full" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
