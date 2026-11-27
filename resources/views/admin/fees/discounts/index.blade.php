@extends('layouts.admin')

@section('title', __('Fee Discounts & Scholarships'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Discounts')]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Discounts & Scholarships: :year', ['year' => $year?->name ?? __('No academic year')]) }}</h1>
            <p class="text-sm text-muted">{{ __('Grant individual student fee concessions or scholarships. Applies to subsequent invoice generations.') }}</p>
        </div>
        <form method="GET" action="{{ route('admin.fees.discounts.index') }}" class="flex items-center gap-2">
            <label for="year-select" class="text-xs font-medium text-muted">{{ __('Academic Year:') }}</label>
            <select id="year-select" name="year" data-auto-submit class="form-input w-auto text-sm">
                @foreach ($years as $id => $name)
                    <option value="{{ $id }}" @selected($year?->id == $id)>{{ $name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @include('admin.fees._nav')

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Add Discount Form (1 Col) --}}
        <div>
            <section class="panel p-5 sm:p-6" aria-labelledby="h-add-discount">
                <h2 id="h-add-discount" class="font-semibold text-ink mb-4">{{ __('Add Discount / Scholarship') }}</h2>
                <form method="POST" action="{{ route('admin.fees.discounts.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $year?->id }}">

                    <div>
                        <label for="admission_no" class="form-label">{{ __('Student Admission No.') }} <span class="text-red-500">*</span></label>
                        <input type="text" id="admission_no" name="admission_no" value="{{ old('admission_no') }}" placeholder="{{ __('e.g. 2083-0001') }}" class="form-input font-mono" required>
                        @error('admission_no') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="kind" class="form-label">{{ __('Concession Kind') }} <span class="text-red-500">*</span></label>
                        <select id="kind" name="kind" class="form-input" required>
                            @foreach (\App\Models\Fees\FeeDiscount::KINDS as $key => $label)
                                <option value="{{ $key }}" @selected(old('kind') === $key)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                        @error('kind') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fee_head_id" class="form-label">{{ __('Target Fee Head') }}</label>
                        <select id="fee_head_id" name="fee_head_id" class="form-input">
                            <option value="">{{ __('Whole invoice (class fees)') }}</option>
                            @foreach ($heads as $id => $name)
                                <option value="{{ $id }}" @selected(old('fee_head_id') == $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-muted">{{ __('Transport and hostel fees get only a discount given for the Transport or Hostel head.') }}</p>
                        @error('fee_head_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3" x-data="{ type: @js(old('type', 'percent')) }">
                        <div>
                            <label for="type" class="form-label">{{ __('Calculation') }} <span class="text-red-500">*</span></label>
                            <select id="type" name="type" x-model="type" class="form-input" required>
                                <option value="percent">{{ __('Percentage (%)') }}</option>
                                <option value="fixed">{{ __('Fixed (Rs)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="value" class="form-label">{{ __('Value') }} <span class="text-red-500">*</span></label>
                            <input type="text" id="value" name="value" value="{{ old('value') }}" :placeholder="type === 'percent' ? @js(__('e.g. 25')) : @js(__('e.g. 500'))" class="form-input" required>
                            @error('value') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="reason" class="form-label">{{ __('Reason / Justification') }}</label>
                        <input type="text" id="reason" name="reason" value="{{ old('reason') }}" placeholder="{{ __('e.g. Sibling discount or Merit scholarship') }}" class="form-input">
                        @error('reason') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full">{{ __('Save Concession') }}</button>
                </form>
            </section>
        </div>

        {{-- Discounts List Table (2 Cols) --}}
        <div class="lg:col-span-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-list">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="h-list" class="font-semibold text-ink">{{ __('Active Concessions (:count)', ['count' => $discounts->count()]) }}</h2>
                    <form method="GET" action="{{ route('admin.fees.discounts.index') }}" class="flex items-center gap-2" role="search">
                        @if ($year)<input type="hidden" name="year" value="{{ $year->id }}">@endif
                        <label for="discount-q" class="sr-only">{{ __('Search by student name, admission number or reason') }}</label>
                        <input type="search" id="discount-q" name="q" value="{{ $q }}" maxlength="50" placeholder="{{ __('Student or reason') }}" class="form-input w-52 text-sm">
                        <button type="submit" class="btn btn-secondary text-sm">{{ __('Search') }}</button>
                        @if ($q !== '')
                            <a href="{{ route('admin.fees.discounts.index', ['year' => $year?->id]) }}" class="text-sm text-muted hover:text-ink">{{ __('Clear') }}</a>
                        @endif
                    </form>
                </div>

                @if ($discounts->isEmpty())
                    <p class="text-sm text-muted">{{ $q !== '' ? __('No concession matches your search.') : __('No student discounts or scholarships assigned for :year.', ['year' => $year?->name]) }}</p>
                @else
                    <div class="overflow-x-auto table-stack relative">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-2.5">{{ __('Student') }}</th>
                                    <th scope="col" class="py-2.5">{{ __('Kind') }}</th>
                                    <th scope="col" class="py-2.5">{{ __('Fee Head') }}</th>
                                    <th scope="col" class="py-2.5 text-right">{{ __('Value') }}</th>
                                    <th scope="col" class="py-2.5">{{ __('Reason') }}</th>
                                    <th scope="col" class="py-2.5 text-right">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($discounts as $d)
                                    <tr>
                                        <td class="py-2.5">
                                            <span class="font-medium text-ink">{{ $d->student?->fullName() }}</span>
                                            <span class="block text-xs font-mono text-muted">{{ $d->student?->admission_no }}</span>
                                        </td>
                                        <td class="py-2.5">
                                            <span class="badge bg-slate-100 capitalize text-slate-700">{{ __(\App\Models\Fees\FeeDiscount::KINDS[$d->kind] ?? $d->kind) }}</span>
                                        </td>
                                        <td class="py-2.5 text-muted">{{ $d->feeHead?->name ?? __('Whole invoice (class fees)') }}</td>
                                        <td class="py-2.5 text-right font-bold text-ink">
                                            @if ($d->type === 'percent')
                                                {{ $d->value }}%
                                            @else
                                                {{ \App\Services\Fees\Money::format($d->value) }}
                                            @endif
                                        </td>
                                        <td class="py-2.5 text-xs text-muted">{{ $d->reason ?? '—' }}</td>
                                        <td class="py-2.5 text-right">
                                            <form method="POST" action="{{ route('admin.fees.discounts.destroy', $d) }}" data-confirm="{{ __('Remove this concession?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-medium">{{ __('Remove') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
