@extends('layouts.admin')

@php $isEdit = $head->exists; @endphp

@section('title', $isEdit ? __('Edit Fee Head: :name', ['name' => $head->name]) : __('New Fee Head'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Fees'), 'url' => route('admin.fees.index')],
        ['label' => __('Fee Heads'), 'url' => route('admin.fees.heads.index')],
        ['label' => $isEdit ? __('Edit :name', ['name' => $head->name]) : __('New Head')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="$isEdit ? __('Edit Fee Head') : __('Add Fee Head')" :description="$isEdit ? $head->name : null" />

    <form method="POST" action="{{ $isEdit ? route('admin.fees.heads.update', $head) : route('admin.fees.heads.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="card p-5 sm:p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="form-label required">{{ __('Fee Head Name') }}</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $head->name) }}" class="form-input" placeholder="{{ __('e.g. Monthly Tuition Fee') }}" required @error('name') aria-invalid="true" @enderror>
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="frequency" class="form-label required">{{ __('Billing Frequency') }}</label>
                    <select id="frequency" name="frequency" class="form-input" required>
                        @foreach (\App\Enums\Fees\FeeFrequency::cases() as $freq)
                            <option value="{{ $freq->value }}" @selected(old('frequency', $head->frequency?->value) === $freq->value)>{{ $freq->label() }}</option>
                        @endforeach
                    </select>
                    @error('frequency') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sort_order" class="form-label">{{ __('Sort Order') }}</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $head->sort_order ?? 0) }}" class="form-input tabular-nums" min="0" max="999">
                    <p class="form-help">{{ __('Lower numbers appear first on fee structures and invoices.') }}</p>
                    @error('sort_order') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <label class="flex cursor-pointer items-start gap-3 sm:col-span-2">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $head->is_active ?? true)) class="mt-0.5 size-4 accent-brand">
                    <span class="text-sm font-medium text-ink">{{ __('Active (available for billing)') }}</span>
                </label>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.fees.heads.index')" :submit="$isEdit ? __('Save Changes') : __('Create Fee Head')" />
    </form>
@endsection
