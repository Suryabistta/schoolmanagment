@extends('layouts.admin')

@section('title', __('One-off Charges'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('One-off charges')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('One-off Charges')" :description="__('Exam form fee, uniform, tour, fine… for one student or a whole section. Each charge shows in the student\'s dues and is collected like any invoice.')" />
    @include('admin.fees._nav')

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="panel p-5 sm:p-6 self-start" aria-labelledby="h-add-charge">
            <h2 id="h-add-charge" class="mb-4 font-semibold text-ink">{{ __('Add a charge') }}</h2>
            @if (! $hasYear)
                <p class="text-sm text-muted">{{ __('Set the current academic year first.') }}</p>
            @elseif ($heads === [])
                <p class="text-sm text-muted">{!! __('Create a fee head first (:link), e.g. "Exam form fee" (one-time).', ['link' => '<a href="'.e(route('admin.fees.heads.create')).'" class="text-link hover:underline">'.e(__('Fee heads')).'</a>']) !!}</p>
            @else
                <form method="POST" action="{{ route('admin.fees.charges.store') }}" class="space-y-4" x-data="{ target: @js(old('target', 'student')) }">
                    @csrf
                    <fieldset>
                        <legend class="form-label">{{ __('Charge') }} <span class="text-red-600" aria-hidden="true">*</span></legend>
                        <div class="flex gap-4 text-sm">
                            <label class="inline-flex items-center gap-1.5"><input type="radio" name="target" value="student" x-model="target"> {{ __('One student') }}</label>
                            <label class="inline-flex items-center gap-1.5"><input type="radio" name="target" value="section" x-model="target"> {{ __('A whole section') }}</label>
                        </div>
                        @error('target') <p class="form-error">{{ $message }}</p> @enderror
                    </fieldset>

                    <div x-show="target === 'student'" x-transition:enter.opacity.duration.150ms>
                        <x-admin.field name="admission_no" :label="__('Admission no.')" :placeholder="__('e.g. 2083-0001')" class="font-mono" />
                    </div>
                    <div x-show="target === 'section'" x-cloak x-transition:enter.opacity.duration.150ms>
                        <x-admin.select name="section_id" :label="__('Section')" :options="$sections" :placeholder="__('Choose')" :help="__('Every active student of the section this academic year.')" />
                    </div>

                    <x-admin.select name="fee_head_id" :label="__('Fee head')" :options="$heads" required />
                    <x-admin.field name="charge_amount" :label="__('Amount per student (Rs)')" inputmode="decimal" required />
                    <div class="grid grid-cols-2 gap-3">
                        <x-admin.select name="bs_month" :label="__('BS month')" :options="$months" :value="$bsMonth" required />
                        <x-admin.field name="bs_year" type="number" :label="__('BS year')" :value="$bsYear" min="2070" max="2100" required />
                    </div>
                    <x-admin.date-field name="due_on" :label="__('Due date')" :help="__('Optional: by default the month\'s due day (not before today).')" />
                    <x-admin.field name="note" :label="__('Note')" maxlength="100" :placeholder="__('e.g. Pokhara educational tour')" />

                    <button type="submit" class="btn btn-primary w-full" data-confirm="{{ __('Add this charge?') }}">{{ __('Add charge') }}</button>
                </form>
            @endif
        </section>

        <section class="panel overflow-hidden lg:col-span-2" aria-labelledby="h-charges">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-4">
                <h2 id="h-charges" class="font-semibold text-ink">{{ __('Charges') }}</h2>
                <form method="GET" action="{{ route('admin.fees.charges.index') }}" class="flex items-center gap-2" role="search">
                    <label for="charge-q" class="sr-only">{{ __('Search charges by student, invoice number or description') }}</label>
                    <input type="search" id="charge-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="50" placeholder="{{ __('Student, invoice no or description') }}" class="form-input w-56 text-sm">
                    <button type="submit" class="btn btn-secondary text-sm">{{ __('Search') }}</button>
                </form>
            </div>
            @if ($charges->isEmpty())
                <p class="p-5 text-sm text-muted">{{ __('No one-off charges yet.') }}</p>
            @else
                <div class="overflow-x-auto table-stack relative">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3">{{ __('Invoice') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Student') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Charge') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Due') }}</th>
                                <th scope="col" class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                                <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($charges as $charge)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs"><a href="{{ route('admin.fees.invoices.show', $charge) }}" class="text-link hover:underline">{{ $charge->invoice_no }}</a></td>
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-ink">{{ $charge->student?->fullName() }}</span>
                                        <span class="block text-xs text-muted">{{ $charge->student?->admission_no }} · {{ $charge->enrollment?->section?->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-muted">
                                        {{ $charge->periodLabel() }}
                                        @if ($charge->creator)<span class="block text-xs">{{ __('Added by :name', ['name' => $charge->creator->name]) }}</span>@endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-muted">{{ \App\Support\NepaliDate::format($charge->due_on) }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-ink">{{ \App\Services\Fees\Money::format($charge->amount) }}</td>
                                    <td class="px-4 py-3"><span class="badge {{ $charge->status->badgeClasses() }}">{{ $charge->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($charges->hasPages())
                    <div class="border-t border-line px-4 py-3">{{ $charges->links() }}</div>
                @endif
            @endif
        </section>
    </div>
@endsection
