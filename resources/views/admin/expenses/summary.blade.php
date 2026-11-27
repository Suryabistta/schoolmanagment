@extends('layouts.admin')

@section('title', 'Income & Expense Financial Summary')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Expenses', 'url' => route('admin.expenses.index')],
        ['label' => 'Financial Summary']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Income & Expense Summary" description="Overview of school revenue (fees collected) versus operational expenditures.">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">Back to Expenses</a>
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.expenses.summary') }}" class="mb-6 flex flex-wrap items-center gap-2">
        <label for="fiscal_year" class="text-xs text-muted">Fiscal year:</label>
        <select id="fiscal_year" name="fiscal_year" class="form-input w-auto text-xs" onchange="this.form.submit()">
            @foreach ($fiscalYears as $fy)
                <option value="{{ $fy }}" @selected($fy === $fiscalYear)>{{ $fy }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-secondary text-xs">Show</button></noscript>
        <span class="text-xs text-muted">{{ $from->format('Y-m-d') }} to {{ $to->format('Y-m-d') }} (1 Shrawan to the end of Asar)</span>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="card p-6 border-l-4 border-l-emerald-500">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Fee Collections (Inflow)</p>
            <p class="text-3xl font-extrabold text-emerald-700 mt-2 font-mono">
                {{ \App\Services\Fees\Money::format($totalIncome) }}
            </p>
            <p class="text-2xs text-muted mt-1">Approved fee receipts in {{ $fiscalYear }} (not cancelled, pending, rejected or test)</p>
        </div>

        <div class="card p-6 border-l-4 border-l-rose-500">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Expenses (Outflow)</p>
            <p class="text-3xl font-extrabold text-rose-700 mt-2 font-mono">
                {{ \App\Services\Fees\Money::format($totalExpense) }}
            </p>
            <p class="text-2xs text-muted mt-1">{{ __('Expense vouchers dated in :year (voided vouchers left out)', ['year' => $fiscalYear]) }}</p>
        </div>

        <div class="card p-6 border-l-4 {{ $netBalance >= 0 ? 'border-l-sky-500' : 'border-l-amber-500' }}">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Net Cash Balance (Surplus)</p>
            <p class="text-3xl font-extrabold font-mono mt-2 {{ $netBalance >= 0 ? 'text-sky-700' : 'text-amber-700' }}">
                {{ \App\Services\Fees\Money::format($netBalance) }}
            </p>
            <p class="text-2xs text-muted mt-1">Inflow minus outflow</p>
        </div>
    </div>

    <div class="card p-6">
        <h3 class="text-base font-semibold text-slate-800 mb-4">Expenditure Breakdown by Category</h3>

        @if ($categoryBreakdown->isEmpty())
            <p class="text-xs text-muted">No categorized expenditure data available.</p>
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
