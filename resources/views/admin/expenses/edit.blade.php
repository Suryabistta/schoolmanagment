@extends('layouts.admin')

@section('title', __('Edit expense :voucher', ['voucher' => $expense->voucher_no]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Edit :voucher', ['voucher' => $expense->voucher_no])]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit expense voucher')" :description="__('Correct a voucher. Every change is kept in the activity log.')" />

    <form method="POST" action="{{ route('admin.expenses.update', $expense) }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @method('PUT')
        <div class="card p-5 sm:p-6">
            @include('admin.expenses.partials.fields')
        </div>
        <x-admin.form-actions :cancel="route('admin.expenses.index')" :submit="__('Save changes')" />
    </form>

    <form method="POST" action="{{ route('admin.expenses.void', $expense) }}" class="card mt-8 max-w-3xl p-5 sm:p-6">
        @csrf
        <h2 class="form-section-title">{{ __('Void this voucher') }}</h2>
        <p class="form-section-help">{{ __('For a voucher entered by mistake or twice. It stays in the list, marked void, and leaves every total. This cannot be undone.') }}</p>
        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-start">
            <div class="min-w-0 flex-1">
                <label for="void_reason" class="form-label required">{{ __('Reason') }}</label>
                <input type="text" name="void_reason" id="void_reason" maxlength="255" value="{{ old('void_reason') }}" class="form-input" placeholder="{{ __('e.g. Entered twice; same bill as EXP-2083-0012') }}" required @error('void_reason') aria-invalid="true" @enderror>
                @error('void_reason')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn-secondary text-red-700 sm:mt-[1.625rem]">{{ __('Void voucher') }}</button>
        </div>
    </form>
@endsection
