@extends('layouts.admin')

@section('title', __('Expense Categories'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Categories')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Expense Categories')" :description="__('Define expenditure accounts (Office Supplies, Electricity, Internet, Maintenance, Fuel).')">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">{{ __('Back to Expenses') }}</a>
    </x-admin.page-header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="card p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Add Expense Category') }}</h3>

            <form method="POST" action="{{ route('admin.expenses.categories.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label required">{{ __('Category Name') }}</label>
                    <input type="text" name="name" id="name" placeholder="{{ __('e.g. Utility Bills, Fuel/Diesel') }}" class="form-input w-full" required>
                </div>

                <div>
                    <label for="code" class="form-label">{{ __('Account Code (Optional)') }}</label>
                    <input type="text" name="code" id="code" placeholder="{{ __('e.g. EXP-101') }}" class="form-input w-full font-mono">
                </div>

                <div>
                    <label for="description" class="form-label">{{ __('Description') }}</label>
                    <textarea name="description" id="description" rows="2" class="form-input w-full"></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-full">{{ __('Save Category') }}</button>
            </form>
        </div>

        <div class="md:col-span-2 card p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Configured Categories') }}</h3>

            @if ($categories->isEmpty())
                <p class="text-xs text-muted">{{ __('No expense categories created yet.') }}</p>
            @else
                <div class="overflow-x-auto table-stack relative">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                                <th class="py-2.5 px-3">{{ __('Name') }}</th>
                                <th class="py-2.5 px-3">{{ __('Code') }}</th>
                                <th class="py-2.5 px-3 text-center">{{ __('Vouchers Count') }}</th>
                                <th class="py-2.5 px-3 text-right">{{ __('Total Spent') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($categories as $cat)
                                <tr>
                                    <td class="py-2.5 px-3 font-medium text-slate-800">{{ $cat->name }}</td>
                                    <td class="py-2.5 px-3 font-mono text-xs text-muted">{{ $cat->code ?? '—' }}</td>
                                    <td class="py-2.5 px-3 text-center text-xs font-mono">{{ $cat->expenses_count }}</td>
                                    <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-800">
                                        {{ \App\Services\Fees\Money::rupees($cat->expenses_sum_amount) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
