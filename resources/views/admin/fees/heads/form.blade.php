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
    <x-admin.page-header :title="$isEdit ? __('Edit Fee Head') : __('Add Fee Head')" :description="__('Specify head name, billing frequency, and display order.')" />
    @include('admin.fees._nav')

    <div class="max-w-xl panel p-5 sm:p-6">
        <form method="POST" action="{{ $isEdit ? route('admin.fees.heads.update', $head) : route('admin.fees.heads.store') }}" class="space-y-4">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div>
                <label for="name" class="form-label">{{ __('Fee Head Name') }} <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $head->name) }}" class="form-input" placeholder="{{ __('e.g. Monthly Tuition Fee') }}" required>
                @error('name') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="frequency" class="form-label">{{ __('Billing Frequency') }} <span class="text-red-500">*</span></label>
                <select id="frequency" name="frequency" class="form-input" required>
                    @foreach (\App\Enums\Fees\FeeFrequency::cases() as $freq)
                        <option value="{{ $freq->value }}" @selected(old('frequency', $head->frequency?->value) === $freq->value)>
                            {{ $freq->label() }}
                        </option>
                    @endforeach
                </select>
                @error('frequency') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sort_order" class="form-label">{{ __('Sort Order') }}</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $head->sort_order ?? 0) }}" class="form-input" min="0" max="999">
                <p class="mt-1 text-xs text-muted">{{ __('Lower numbers appear first on fee structures and invoices.') }}</p>
                @error('sort_order') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $head->is_active ?? true)) class="rounded border-line text-brand">
                    <span class="text-sm font-medium text-ink">{{ __('Active (available for billing)') }}</span>
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-line">
                <a href="{{ route('admin.fees.heads.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? __('Save Changes') : __('Create Fee Head') }}</button>
            </div>
        </form>
    </div>
@endsection
