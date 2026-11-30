@extends('layouts.admin')

@section('title', __('Expense Categories'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Categories')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Expense Categories')" :description="__('Define expenditure accounts (Office Supplies, Electricity, Internet, Maintenance, Fuel).')" />

    <form method="POST" action="{{ route('admin.expenses.categories.store') }}" class="card mb-6 p-5" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        <h2 class="card-title mb-4">{{ __('Add Expense Category') }}</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_minmax(0,1.4fr)_auto] lg:items-end">
            <div>
                <label for="name" class="form-label required">{{ __('Category Name') }}</label>
                <input type="text" name="name" id="name" placeholder="{{ __('e.g. Utility Bills, Fuel/Diesel') }}" class="form-input" required @error('name') aria-invalid="true" @enderror>
            </div>
            <div>
                <label for="code" class="form-label">{{ __('Account Code (Optional)') }}</label>
                <input type="text" name="code" id="code" placeholder="{{ __('e.g. EXP-101') }}" class="form-input font-mono" @error('code') aria-invalid="true" @enderror>
            </div>
            <div class="sm:col-span-2 lg:col-span-1">
                <label for="description" class="form-label">{{ __('Description') }}</label>
                <textarea name="description" id="description" rows="1" class="form-input resize-none"></textarea>
            </div>
            <div>
                <button type="submit" class="btn btn-primary w-full lg:w-auto" :disabled="saving"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Save Category') }}</button>
            </div>
        </div>
        @if ($errors->hasAny(['name', 'code', 'description']))
            <p class="form-error">{{ $errors->first('name') ?: $errors->first('code') ?: $errors->first('description') }}</p>
        @endif
    </form>

    @if ($categories->isEmpty())
        <x-admin.empty :title="__('No expense categories created yet.')" icon="tag" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Code') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Vouchers Count') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Total Spent') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($categories as $cat)
                <tr>
                    <td class="px-4 py-3 font-medium text-ink">{{ $cat->name }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-muted">{{ $cat->code ?? '—' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $cat->expenses_count }}</td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ \App\Services\Fees\Money::rupees($cat->expenses_sum_amount) }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
