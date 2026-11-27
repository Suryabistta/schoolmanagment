@extends('layouts.admin')

@section('title', __('Record School Expense'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Record Expense')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Record School Expense')" :description="__('Log daily operational expenditure voucher with payment method and payee.')">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">{{ __('Back to Expenses') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please fix the following errors:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.expenses.store') }}" class="card p-6 space-y-4">
            @csrf

            @include('admin.expenses.partials.fields')

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save Expense Voucher') }}</button>
            </div>
        </form>
    </div>
@endsection
