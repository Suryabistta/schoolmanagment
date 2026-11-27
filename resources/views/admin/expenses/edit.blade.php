@extends('layouts.admin')

@section('title', __('Edit expense :voucher', ['voucher' => $expense->voucher_no]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Expenses'), 'url' => route('admin.expenses.index')],
        ['label' => __('Edit :voucher', ['voucher' => $expense->voucher_no])]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Edit expense voucher')" :description="__('Correct a voucher. Every change is kept in the activity log.')">
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">{{ __('Back to Expenses') }}</a>
    </x-admin.page-header>

    @if ($errors->hasAny(['voucher_no', 'date', 'expense_category_id', 'amount', 'payment_mode', 'paid_to', 'notes']))
        <div class="mb-6 max-w-2xl rounded-lg bg-rose-50 p-4 border border-rose-200">
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl space-y-6">
        <form method="POST" action="{{ route('admin.expenses.update', $expense) }}" class="card p-6 space-y-4">
            @csrf
            @method('PUT')

            @include('admin.expenses.partials.fields')

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save changes') }}</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.expenses.void', $expense) }}" class="card p-6 space-y-3 border-rose-200">
            @csrf
            <h2 class="text-sm font-semibold text-rose-800">{{ __('Void this voucher') }}</h2>
            <p class="text-xs text-muted">{{ __('For a voucher entered by mistake or twice. It stays in the list, marked void, and leaves every total. This cannot be undone.') }}</p>
            <div>
                <label for="void_reason" class="form-label required">{{ __('Reason') }}</label>
                <input type="text" name="void_reason" id="void_reason" maxlength="255" value="{{ old('void_reason') }}" class="form-input w-full" placeholder="{{ __('e.g. Entered twice; same bill as EXP-2083-0012') }}" required>
                @error('void_reason')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn btn-secondary text-rose-700 border-rose-200 hover:bg-rose-50">{{ __('Void voucher') }}</button>
            </div>
        </form>
    </div>
@endsection
