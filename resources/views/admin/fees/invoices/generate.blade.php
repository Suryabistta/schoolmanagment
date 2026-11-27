@extends('layouts.admin')

@section('title', __('Generate Monthly Fee Invoices'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Fees'), 'url' => route('admin.fees.index')],
        ['label' => __('Invoices'), 'url' => route('admin.fees.invoices.index')],
        ['label' => __('Generate')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Generate Fee Invoices')" />

    <div class="grid max-w-6xl grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <form method="POST" action="{{ route('admin.fees.invoices.store') }}" class="min-w-0" data-confirm="{{ __('Generate invoices for this billing period?') }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <div class="card space-y-5 p-5 sm:p-6">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="academic_year_id" class="form-label required">{{ __('Academic Year') }}</label>
                        <select id="academic_year_id" name="academic_year_id" class="form-input" required>
                            @foreach ($years as $id => $name)
                                <option value="{{ $id }}" @selected(old('academic_year_id', $currentYearId) == $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('academic_year_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="school_class_id" class="form-label">{{ __('Target Class') }}</label>
                        <select id="school_class_id" name="school_class_id" class="form-input">
                            <option value="">{{ __('All Classes (School-wide)') }}</option>
                            @foreach ($classes as $id => $label)
                                <option value="{{ $id }}" @selected(old('school_class_id') == $id)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="form-help">{{ __('Leave as "All Classes" to invoice the whole school in one batch.') }}</p>
                        @error('school_class_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="bs_month" class="form-label required">{{ __('BS Month') }}</label>
                        <select id="bs_month" name="bs_month" class="form-input" required>
                            @foreach ($months as $num => $name)
                                <option value="{{ $num }}" @selected(old('bs_month', $bsMonth) == $num)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('bs_month') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="bs_year" class="form-label required">{{ __('BS Year') }}</label>
                        <input type="number" id="bs_year" name="bs_year" value="{{ old('bs_year', $bsYear) }}" class="form-input tabular-nums" min="2070" max="2100" required>
                        @error('bs_year') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="due_day" class="form-label required">{{ __('Due Day of Month (BS)') }}</label>
                        <input type="number" id="due_day" name="due_day" value="{{ old('due_day', $dueDay) }}" class="form-input tabular-nums" min="1" max="32" required>
                        <p class="form-help">{{ __('The date on which invoices become overdue (late fines apply after grace days).') }}</p>
                        @error('due_day') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-1 rounded-(--radius-control) bg-surface p-4 text-sm text-muted">
                    <p>{{ __('Each student\'s bill has the class fee structure, plus the monthly fare of a bus assignment and the room fee of a hostel bed held at any time in the month.') }}</p>
                    <p>{{ __('Running it again is safe: existing invoices only get the lines they are missing (for example a bus assignment made since).') }}</p>
                    <p>{{ __('Large batches run in the background and show their progress.') }}</p>
                </div>
            </div>

            <x-admin.form-actions :cancel="route('admin.fees.invoices.index')" :submit="__('Generate Invoices Now')" />
        </form>

        <section class="card" aria-labelledby="h-runs">
            <div class="card-header"><h2 id="h-runs" class="card-title">{{ __('Recent generations') }}</h2></div>
            @if ($runs->isEmpty())
                <p class="p-5 text-sm text-muted">{{ __('None yet.') }}</p>
            @else
                <ul class="divide-y divide-line-soft text-sm">
                    @foreach ($runs as $run)
                        <li class="px-5 py-3">
                            <a href="{{ route('admin.fees.invoices.runs.show', $run) }}" class="link-action">{{ $run->periodLabel() }} · {{ $run->schoolClass?->label() ?? __('Whole school') }}</a>
                            <span class="mt-0.5 block text-xs text-muted">
                                @include('admin.fees.invoices._run-status', ['run' => $run])
                                · {{ \App\Support\NepaliDate::format($run->created_at, withTime: true) }}@if ($run->starter) · {{ $run->starter->name }}@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
