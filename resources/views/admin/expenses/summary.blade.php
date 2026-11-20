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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="card p-6 border-l-4 border-l-emerald-500">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Fee Collections (Inflow)</p>
            <p class="text-3xl font-extrabold text-emerald-700 mt-2 font-mono">
                Rs. {{ number_format($totalIncome, 2) }}
            </p>
            <p class="text-2xs text-muted mt-1">Verified student fee receipts</p>
        </div>

        <div class="card p-6 border-l-4 border-l-rose-500">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Expenses (Outflow)</p>
            <p class="text-3xl font-extrabold text-rose-700 mt-2 font-mono">
                Rs. {{ number_format($totalExpense, 2) }}
            </p>
            <p class="text-2xs text-muted mt-1">Recorded operational vouchers</p>
        </div>

        <div class="card p-6 border-l-4 {{ $netBalance >= 0 ? 'border-l-sky-500' : 'border-l-amber-500' }}">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Net Cash Balance (Surplus)</p>
            <p class="text-3xl font-extrabold font-mono mt-2 {{ $netBalance >= 0 ? 'text-sky-700' : 'text-amber-700' }}">
                Rs. {{ number_format($netBalance, 2) }}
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
                        $percent = $totalExpense > 0 ? round(($cat->expenses_sum_amount / $totalExpense) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-slate-800 mb-1">
                            <span>{{ $cat->name }}</span>
                            <span class="font-mono">Rs. {{ number_format($cat->expenses_sum_amount, 2) }} ({{ $percent }}%)</span>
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
