@extends('layouts.admin')

@section('title', __('One-off Charges'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('One-off charges')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('One-off Charges')" :description="__('Exam form fee, uniform, tour or a fine, for one student or a whole section.')" />

    <section class="card mb-6" aria-labelledby="h-add-charge">
        <div class="card-header">
            <div class="min-w-0">
                <h2 id="h-add-charge" class="card-title">{{ __('Add a charge') }}</h2>
                <p class="card-subtitle">{{ __('Each charge shows in the student\'s dues and is collected like any invoice.') }}</p>
            </div>
        </div>
        @if (! $hasYear)
            <p class="p-5 text-sm text-muted">{{ __('Set the current academic year first.') }}</p>
        @elseif ($heads === [])
            <p class="p-5 text-sm text-muted">{!! __('Create a fee head first (:link), e.g. "Exam form fee" (one-time).', ['link' => '<a href="'.e(route('admin.fees.heads.create')).'" class="text-link hover:underline">'.e(__('Fee heads')).'</a>']) !!}</p>
        @else
            <form method="POST" action="{{ route('admin.fees.charges.store') }}" class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 xl:grid-cols-4" x-data="{ target: @js(old('target', 'student')) }">
                @csrf
                <fieldset>
                    <legend class="form-label required">{{ __('Charge') }}</legend>
                    <div class="flex min-h-10 flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink">
                        <label class="inline-flex items-center gap-2"><input type="radio" name="target" value="student" x-model="target" class="size-4 accent-brand"> {{ __('One student') }}</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="target" value="section" x-model="target" class="size-4 accent-brand"> {{ __('A whole section') }}</label>
                    </div>
                    @error('target') <p class="form-error">{{ $message }}</p> @enderror
                </fieldset>

                <div x-show="target === 'student'" x-transition:enter.opacity.duration.150ms>
                    <x-admin.field name="admission_no" :label="__('Admission no.')" :placeholder="__('e.g. 2083-0001')" class="tabular-nums" />
                </div>
                <div x-show="target === 'section'" x-cloak x-transition:enter.opacity.duration.150ms>
                    <x-admin.select name="section_id" :label="__('Section')" :options="$sections" :placeholder="__('Choose')" :help="__('Every active student of the section this academic year.')" />
                </div>

                <x-admin.select name="fee_head_id" :label="__('Fee head')" :options="$heads" required />
                <x-admin.field name="charge_amount" :label="__('Amount per student (Rs)')" inputmode="decimal" required />
                <x-admin.select name="bs_month" :label="__('BS month')" :options="$months" :value="$bsMonth" required />
                <x-admin.field name="bs_year" type="number" :label="__('BS year')" :value="$bsYear" min="2070" max="2100" required />
                <x-admin.date-field name="due_on" :label="__('Due date')" :help="__('Optional: by default the month\'s due day (not before today).')" />
                <x-admin.field name="note" :label="__('Note')" maxlength="100" :placeholder="__('e.g. Pokhara educational tour')" />

                <div class="sm:col-span-2 xl:col-span-4">
                    <button type="submit" class="btn btn-primary" data-confirm="{{ __('Add this charge?') }}"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add charge') }}</button>
                </div>
            </form>
        @endif
    </section>

    <section aria-label="{{ __('Charges') }}">
        <form method="GET" action="{{ route('admin.fees.charges.index') }}" class="toolbar" role="search">
            <div class="toolbar-search">
                <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                <label for="charge-q" class="sr-only">{{ __('Search charges by student, invoice number or description') }}</label>
                <input type="search" id="charge-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="50" placeholder="{{ __('Student, invoice no or description') }}" class="form-input">
            </div>
            <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
            @if (filled($filters['q'] ?? null))
                <a href="{{ route('admin.fees.charges.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
            @endif
        </form>

        @if ($charges->isEmpty())
            <x-admin.empty :title="__('No one-off charges yet.')" icon="receipt-percent" :action-icon="null" />
        @else
            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Invoice') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Charge') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Due') }}</th>
                        <th class="px-4 py-3 text-right font-medium">{{ __('Amount') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($charges as $charge)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route('admin.fees.invoices.show', $charge) }}" class="link-action tabular-nums">{{ $charge->invoice_no }}</a></td>
                        <td class="px-4 py-3">
                            <span class="font-medium text-ink">{{ $charge->student?->fullName() }}</span>
                            <span class="block text-xs text-muted"><span class="tabular-nums">{{ $charge->student?->admission_no }}</span> · {{ $charge->enrollment?->section?->label() }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-ink">{{ $charge->periodLabel() }}</span>
                            @if ($charge->creator)<span class="block text-xs text-muted">{{ __('Added by :name', ['name' => $charge->creator->name]) }}</span>@endif
                        </td>
                        <td class="px-4 py-3 text-muted">{{ \App\Support\NepaliDate::format($charge->due_on) }}</td>
                        <td class="px-4 py-3 text-right font-medium whitespace-nowrap tabular-nums text-ink">{{ \App\Services\Fees\Money::format($charge->amount) }}</td>
                        <td class="px-4 py-3"><span class="badge {{ $charge->status->badgeClasses() }}">{{ $charge->status->label() }}</span></td>
                    </tr>
                @endforeach
            </x-admin.table>
            @if ($charges->hasPages())
                <div class="mt-6">{{ $charges->links() }}</div>
            @endif
        @endif
    </section>
@endsection
