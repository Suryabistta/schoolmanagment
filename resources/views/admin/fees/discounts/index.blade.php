@extends('layouts.admin')

@section('title', __('Fee Discounts & Scholarships'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Discounts')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Discounts & Scholarships: :year', ['year' => $year?->name ?? __('No academic year')])" :description="__('Grant individual student fee concessions or scholarships. Applies to subsequent invoice generations.')" />

    <section class="card mb-6" aria-labelledby="h-add-discount">
        <div class="card-header"><h2 id="h-add-discount" class="card-title">{{ __('Add Discount / Scholarship') }}</h2></div>
        <form method="POST" action="{{ route('admin.fees.discounts.store') }}" class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 xl:grid-cols-4">
            @csrf
            <input type="hidden" name="academic_year_id" value="{{ $year?->id }}">

            <div>
                <label for="admission_no" class="form-label required">{{ __('Student Admission No.') }}</label>
                <input type="text" id="admission_no" name="admission_no" value="{{ old('admission_no') }}" placeholder="{{ __('e.g. 2083-0001') }}" class="form-input tabular-nums" required>
                @error('admission_no') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="kind" class="form-label required">{{ __('Concession Kind') }}</label>
                <select id="kind" name="kind" class="form-input" required>
                    @foreach (\App\Models\Fees\FeeDiscount::KINDS as $key => $label)
                        <option value="{{ $key }}" @selected(old('kind') === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
                @error('kind') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="fee_head_id" class="form-label">{{ __('Target Fee Head') }}</label>
                <select id="fee_head_id" name="fee_head_id" class="form-input">
                    <option value="">{{ __('Whole invoice (class fees)') }}</option>
                    @foreach ($heads as $id => $name)
                        <option value="{{ $id }}" @selected(old('fee_head_id') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                <p class="form-help">{{ __('Transport and hostel fees get only a discount given for the Transport or Hostel head.') }}</p>
                @error('fee_head_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-5 sm:col-span-2" x-data="{ type: @js(old('type', 'percent')) }">
                <div>
                    <label for="type" class="form-label required">{{ __('Calculation') }}</label>
                    <select id="type" name="type" x-model="type" class="form-input" required>
                        <option value="percent">{{ __('Percentage (%)') }}</option>
                        <option value="fixed">{{ __('Fixed (Rs)') }}</option>
                    </select>
                </div>
                <div>
                    <label for="value" class="form-label required">{{ __('Value') }}</label>
                    <input type="text" id="value" name="value" value="{{ old('value') }}" :placeholder="type === 'percent' ? @js(__('e.g. 25')) : @js(__('e.g. 500'))" class="form-input tabular-nums" required>
                    @error('value') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="sm:col-span-2">
                <label for="reason" class="form-label">{{ __('Reason / Justification') }}</label>
                <input type="text" id="reason" name="reason" value="{{ old('reason') }}" placeholder="{{ __('e.g. Sibling discount or Merit scholarship') }}" class="form-input">
                @error('reason') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2 xl:col-span-4">
                <button type="submit" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Save Concession') }}</button>
            </div>
        </form>
    </section>

    <section aria-label="{{ __('Active Concessions (:count)', ['count' => $discounts->count()]) }}">
        <form method="GET" action="{{ route('admin.fees.discounts.index') }}" class="toolbar" role="search">
            <label for="year-select" class="sr-only">{{ __('Academic Year') }}</label>
            <select id="year-select" name="year" data-auto-submit class="form-select">
                @foreach ($years as $id => $name)
                    <option value="{{ $id }}" @selected($year?->id == $id)>{{ $name }}</option>
                @endforeach
            </select>
            <div class="toolbar-search">
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <label for="discount-q" class="sr-only">{{ __('Search by student name, admission number or reason') }}</label>
                <input type="search" id="discount-q" name="q" value="{{ $q }}" maxlength="50" placeholder="{{ __('Student or reason') }}" class="form-input">
            </div>
            <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
            @if ($q !== '')
                <a href="{{ route('admin.fees.discounts.index', ['year' => $year?->id]) }}" class="btn btn-ghost">{{ __('Clear') }}</a>
            @endif
        </form>

        @if ($discounts->isEmpty())
            <x-admin.empty :title="$q !== '' ? __('No concession matches your search.') : __('No student discounts or scholarships assigned for :year.', ['year' => $year?->name])" icon="receipt-percent" />
        @else
            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Kind') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Fee Head') }}</th>
                        <th class="px-4 py-3 text-right font-medium">{{ __('Value') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Reason') }}</th>
                        <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </x-slot:head>
                @foreach ($discounts as $d)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-medium text-ink">{{ $d->student?->fullName() }}</span>
                            <span class="block text-xs text-muted tabular-nums">{{ $d->student?->admission_no }}</span>
                        </td>
                        <td class="px-4 py-3"><span class="badge badge-neutral">{{ __(\App\Models\Fees\FeeDiscount::KINDS[$d->kind] ?? $d->kind) }}</span></td>
                        <td class="px-4 py-3 text-muted">{{ $d->feeHead?->name ?? __('Whole invoice (class fees)') }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">
                            @if ($d->type === 'percent')
                                {{ $d->value }}%
                            @else
                                {{ \App\Services\Fees\Money::format($d->value) }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $d->reason ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.fees.discounts.destroy', $d) }}" data-confirm="{{ __('Remove this concession?') }}" class="flex justify-end gap-3">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-action text-red-700">{{ __('Remove') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </section>
@endsection
