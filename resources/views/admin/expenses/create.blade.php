@extends('layouts.admin')

@section('title', __('Record School Expense'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Record Expense')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Record School Expense')" :description="__('Log daily operational expenditure voucher with payment method and payee.')" />

    <form method="POST" action="{{ route('admin.expenses.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        <div class="card p-5 sm:p-6">
            @include('admin.expenses.partials.fields')
        </div>
        <x-admin.form-actions :cancel="route('admin.expenses.index')" :submit="__('Save Expense Voucher')" />
    </form>
@endsection
