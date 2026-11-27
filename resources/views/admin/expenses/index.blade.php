@extends('layouts.admin')

@section('title', __('Expenses'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses')]
    ]" />
@endsection

@php $modes = ['cash' => __('Cash'), 'bank_transfer' => __('Bank Transfer'), 'cheque' => __('Cheque'), 'esewa' => 'eSewa', 'khalti' => 'Khalti']; @endphp

@section('content')
    <x-admin.page-header :title="__('Expenses')" :description="__('Record and audit operational expenses: office supplies, utilities, fuel, maintenance.')">
        <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Record Expense') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Total Expenses (All Time)') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::rupees($stats['total_expenses_amount']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __("This Month's Outflow") }}</p>
            <p class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::rupees($stats['this_month_amount']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Total Vouchers Logged') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_vouchers']) }}</p>
            @if ($stats['voided_vouchers'] > 0)
                <p class="kpi-note">{{ __(':count voided (not counted)', ['count' => number_format($stats['voided_vouchers'])]) }}</p>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.expenses.index') }}" class="toolbar" role="search">
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="expense-search" class="sr-only">{{ __('Search voucher or payee') }}</label>
            <input id="expense-search" type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search voucher, payee...') }}" class="form-input">
        </div>
        <label for="expense-category" class="sr-only">{{ __('Category') }}</label>
        <select id="expense-category" name="category_id" class="form-select">
            <option value="">{{ __('All Categories') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->hasAny(['search', 'category_id', 'payment_mode']))
            <a href="{{ route('admin.expenses.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($expenses->isEmpty())
        <x-admin.empty :title="__('No expenses recorded yet.')" icon="receipt-percent" :action="route('admin.expenses.create')" :action-label="__('Record First Expense')" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Voucher No') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Date') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Category') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Paid To') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Mode') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Amount (NPR)') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($expenses as $exp)
                <tr @class(['bg-slate-50/60' => $exp->isVoided()])>
                    <td class="px-4 py-3">
                        <span @class(['font-medium whitespace-nowrap tabular-nums', 'text-ink' => ! $exp->isVoided(), 'text-muted' => $exp->isVoided()])>{{ $exp->voucher_no }}</span>
                        @if ($exp->isVoided())
                            <span class="badge badge-danger ml-1">{{ __('Void') }}</span>
                        @endif
                    </td>
                    @php [$dateMain, $dateOther] = array_pad(explode(' (', \App\Support\NepaliDate::format($exp->date), 2), 2, null); @endphp
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="block text-ink">{{ $dateMain }}</span>
                        @if ($dateOther)<span class="block text-xs text-muted">({{ $dateOther }}</span>@endif
                    </td>
                    <td class="px-4 py-3"><span class="badge badge-neutral">{{ $exp->category?->name ?? __('General') }}</span></td>
                    <td class="px-4 py-3">
                        <span @class(['font-medium', 'text-ink' => ! $exp->isVoided(), 'text-muted' => $exp->isVoided()])>{{ $exp->paid_to }}</span>
                        @if ($exp->notes)
                            <span class="block max-w-xs truncate text-xs text-muted">{{ $exp->notes }}</span>
                        @endif
                        @if ($exp->isVoided())
                            <span class="block text-xs text-red-700">{{ __('Voided :date: :reason', ['date' => $exp->voided_at->format('Y-m-d'), 'reason' => $exp->void_reason]) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $modes[$exp->payment_mode] ?? str_replace('_', ' ', $exp->payment_mode) }}</td>
                    <td @class(['px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums', 'text-ink' => ! $exp->isVoided(), 'text-muted line-through' => $exp->isVoided()])>
                        {{ \App\Services\Fees\Money::rupees($exp->amount) }}
                    </td>
                    <td class="px-4 py-3">
                        @unless ($exp->isVoided())
                            <div class="flex justify-end gap-3"><a href="{{ route('admin.expenses.edit', $exp) }}" class="link-action">{{ __('Edit') }}</a></div>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($expenses->hasPages())
            <div class="mt-6">{{ $expenses->links() }}</div>
        @endif
    @endif
@endsection
