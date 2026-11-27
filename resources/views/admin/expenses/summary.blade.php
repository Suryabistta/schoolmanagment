@extends('layouts.admin')

@section('title', __('Income & Expense Financial Summary'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Financial Summary')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Income & Expense Summary')" :description="__('Overview of school revenue (fees collected) versus operational expenditures.')" />

    <form method="GET" action="{{ route('admin.expenses.summary') }}" class="toolbar">
        <label for="fiscal_year" class="sr-only">{{ __('Fiscal year:') }}</label>
        <select id="fiscal_year" name="fiscal_year" class="form-select tabular-nums" data-auto-submit>
            @foreach ($fiscalYears as $fy)
                <option value="{{ $fy }}" @selected($fy === $fiscalYear)>{{ $fy }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-secondary">{{ __('Show') }}</button></noscript>
        <span class="text-sm text-muted">{{ __(':from to :to (1 Shrawan to the end of Asar)', ['from' => \App\Support\NepaliDate::format($from), 'to' => \App\Support\NepaliDate::format($to)]) }}</span>
    </form>

    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Total Fee Collections (Inflow)') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::format($totalIncome) }}</p>
            <dl class="space-y-1 border-t border-line-soft pt-3 text-sm">
                <div class="flex justify-between gap-2">
                    <dt class="text-muted">{{ __('Fee receipts') }}</dt>
                    <dd class="tabular-nums text-ink">{{ \App\Services\Fees\Money::format($feeReceipts) }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-muted">{{ __('Refunds') }}</dt>
                    <dd class="tabular-nums text-ink">− {{ \App\Services\Fees\Money::format($refunds) }}</dd>
                </div>
            </dl>
            <p class="kpi-note">{{ __('Approved fee receipts in :year (not cancelled, pending, rejected or test), less advance refunded to payers in the year', ['year' => $fiscalYear]) }}</p>
        </div>

        <div class="card kpi">
            <p class="kpi-label">{{ __('Total Expenses (Outflow)') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::format($totalExpense) }}</p>
            <p class="kpi-note">{{ __('Expense vouchers dated in :year (voided vouchers left out)', ['year' => $fiscalYear]) }}</p>
        </div>

        <div class="card kpi">
            <p class="kpi-label">
                {{ __('Net Cash Balance (Surplus)') }}
                @if ($netBalance < 0)<span class="badge badge-warning">{{ __('Deficit') }}</span>@endif
            </p>
            <p @class(['kpi-value whitespace-nowrap', 'text-red-700' => $netBalance < 0])>{{ \App\Services\Fees\Money::format($netBalance) }}</p>
            <p class="kpi-note">{{ __('Inflow minus outflow') }}</p>
        </div>
    </div>

    <section class="card" aria-labelledby="h-breakdown">
        <div class="card-header"><h2 id="h-breakdown" class="card-title">{{ __('Expenditure Breakdown by Category') }}</h2></div>
        <div class="p-5">
            @if ($categoryBreakdown->isEmpty())
                <p class="text-sm text-muted">{{ __('No categorized expenditure data available.') }}</p>
            @else
                <ul class="space-y-4">
                    @foreach ($categoryBreakdown as $cat)
                        @php $percent = $totalExpense > 0 ? round(($cat['amount'] / $totalExpense) * 100, 1) : 0; @endphp
                        <li>
                            <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                                <span class="font-medium text-ink">{{ $cat['name'] }}</span>
                                <span class="whitespace-nowrap tabular-nums text-ink">{{ \App\Services\Fees\Money::format($cat['amount']) }} <span class="text-muted">({{ $percent }}%)</span></span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100" role="presentation">
                                <div class="h-full rounded-full bg-brand" style="width: {{ $percent }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endsection
