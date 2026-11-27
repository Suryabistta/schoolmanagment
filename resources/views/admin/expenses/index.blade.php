@extends('layouts.admin')

@section('title', __('Daily School Expenses'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Daily School Expenses')" :description="__('Record and audit operational expenses: office supplies, utilities, fuel, maintenance.')">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.expenses.summary') }}" class="btn btn-secondary">
                <x-heroicon-o-chart-pie class="size-4 mr-1.5" />
                <span>{{ __('Financial Summary') }}</span>
            </a>
            <a href="{{ route('admin.expenses.categories') }}" class="btn btn-secondary">
                <x-heroicon-o-tag class="size-4 mr-1.5" />
                <span>{{ __('Categories') }}</span>
            </a>
            <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Record Expense') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Expenses (All Time)') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1 font-mono">
                {{ \App\Services\Fees\Money::rupees($stats['total_expenses_amount']) }}
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __("This Month's Outflow") }}</p>
            <p class="text-2xl font-bold text-rose-600 mt-1 font-mono">
                {{ \App\Services\Fees\Money::rupees($stats['this_month_amount']) }}
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Total Vouchers Logged') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1 font-mono">
                {{ number_format($stats['total_vouchers']) }}
            </p>
            @if ($stats['voided_vouchers'] > 0)
                <p class="text-2xs text-muted mt-1">{{ __(':count voided (not counted)', ['count' => number_format($stats['voided_vouchers'])]) }}</p>
            @endif
        </div>
    </div>

    <div class="card p-6">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('admin.expenses.index') }}" class="flex flex-1 flex-wrap items-center gap-3 w-full sm:w-auto">
                <div class="relative flex-1 max-w-xs">
                    <label for="expense-search" class="sr-only">{{ __('Search voucher or payee') }}</label>
                    <input id="expense-search" type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search voucher, payee...') }}" class="form-input w-full pl-9">
                    <x-heroicon-o-magnifying-glass class="size-4 absolute left-3 top-1/2 -translate-y-1/2 text-muted" aria-hidden="true" />
                </div>
                <label for="expense-category" class="sr-only">{{ __('Category') }}</label>
                <select id="expense-category" name="category_id" class="form-select text-xs">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
                @if (request()->hasAny(['search', 'category_id', 'payment_mode']))
                    <a href="{{ route('admin.expenses.index') }}" class="text-xs text-muted hover:underline">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        @if ($expenses->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-receipt-percent class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No expenses recorded yet.') }}</p>
                <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary mt-4">{{ __('Record First Expense') }}</a>
            </div>
        @else
            <div class="overflow-x-auto table-stack relative">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                            <th class="py-3 px-4">{{ __('Voucher No') }}</th>
                            <th class="py-3 px-4">{{ __('Date') }}</th>
                            <th class="py-3 px-4">{{ __('Category') }}</th>
                            <th class="py-3 px-4">{{ __('Paid To') }}</th>
                            <th class="py-3 px-4">{{ __('Mode') }}</th>
                            <th class="py-3 px-4 text-right">{{ __('Amount (NPR)') }}</th>
                            <th class="py-3 px-4 text-right"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($expenses as $exp)
                            <tr @class(['hover:bg-slate-50/50', 'bg-slate-50 text-muted' => $exp->isVoided()])>
                                <td class="py-3 px-4 font-mono font-semibold text-xs text-slate-800">
                                    {{ $exp->voucher_no }}
                                    @if ($exp->isVoided())
                                        <span class="ml-1 inline-flex items-center rounded bg-rose-50 px-1.5 py-0.5 font-sans text-2xs font-semibold uppercase text-rose-700">{{ __('Void') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs font-mono">
                                    {{ \App\Support\NepaliDate::format($exp->date) }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ $exp->category?->name ?? __('General') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $exp->paid_to }}</div>
                                    @if ($exp->notes)
                                        <div class="text-xs text-muted truncate max-w-xs">{{ $exp->notes }}</div>
                                    @endif
                                    @if ($exp->isVoided())
                                        <div class="text-xs text-rose-700">{{ __('Voided :date: :reason', ['date' => $exp->voided_at->format('Y-m-d'), 'reason' => $exp->void_reason]) }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-xs uppercase font-medium text-slate-600">
                                    {{ ['cash' => __('Cash'), 'bank_transfer' => __('Bank Transfer'), 'cheque' => __('Cheque')][$exp->payment_mode] ?? str_replace('_', ' ', $exp->payment_mode) }}
                                </td>
                                <td @class(['py-3 px-4 text-right font-mono font-bold', 'text-rose-700' => ! $exp->isVoided(), 'line-through text-muted' => $exp->isVoided()])>
                                    {{ \App\Services\Fees\Money::rupees($exp->amount) }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @unless ($exp->isVoided())
                                        <a href="{{ route('admin.expenses.edit', $exp) }}" class="text-primary hover:underline text-xs font-medium">{{ __('Edit') }}</a>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
@endsection
