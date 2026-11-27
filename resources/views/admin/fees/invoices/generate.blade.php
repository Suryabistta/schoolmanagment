@extends('layouts.admin')

@section('title', 'Generate Monthly Fee Invoices')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Fees', 'url' => route('admin.fees.index')],
        ['label' => 'Invoices', 'url' => route('admin.fees.invoices.index')],
        ['label' => 'Generate']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Generate Fee Invoices" description="Bulk generate monthly fee invoices from the fee structure, bus fares and hostel room fees of active students." />
    @include('admin.fees._nav')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,36rem)_1fr]">
    <div class="panel p-5 sm:p-6">
        <form method="POST" action="{{ route('admin.fees.invoices.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="academic_year_id" class="form-label">Academic Year <span class="text-red-500">*</span></label>
                <select id="academic_year_id" name="academic_year_id" class="form-input" required>
                    @foreach ($years as $id => $name)
                        <option value="{{ $id }}" @selected(old('academic_year_id', $currentYearId) == $id)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('academic_year_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="school_class_id" class="form-label">Target Class</label>
                <select id="school_class_id" name="school_class_id" class="form-input">
                    <option value="">All Classes (School-wide)</option>
                    @foreach ($classes as $id => $label)
                        <option value="{{ $id }}" @selected(old('school_class_id') == $id)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">Leave as "All Classes" to invoice the whole school in one batch.</p>
                @error('school_class_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="bs_year" class="form-label">BS Year <span class="text-red-500">*</span></label>
                    <input type="number" id="bs_year" name="bs_year" value="{{ old('bs_year', $bsYear) }}" class="form-input" min="2070" max="2100" required>
                    @error('bs_year') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="bs_month" class="form-label">BS Month <span class="text-red-500">*</span></label>
                    <select id="bs_month" name="bs_month" class="form-input" required>
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected(old('bs_month', $bsMonth) == $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('bs_month') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="due_day" class="form-label">Due Day of Month (BS) <span class="text-red-500">*</span></label>
                <input type="number" id="due_day" name="due_day" value="{{ old('due_day', $dueDay) }}" class="form-input" min="1" max="32" required>
                <p class="mt-1 text-xs text-muted">The date on which invoices become overdue (late fines apply after grace days).</p>
                @error('due_day') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <p class="text-xs text-muted">
                Each student's bill has the class fee structure, plus the monthly fare of a bus assignment and the room fee of a hostel bed held at any time in the month.
                Running it again is safe: existing invoices only get the lines they are missing (for example a bus assignment made since).
                Large batches run in the background and show their progress.
            </p>

            <div class="pt-4 border-t border-line flex items-center justify-between">
                <a href="{{ route('admin.fees.invoices.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" onclick="return confirm('Generate invoices for this billing period?')">
                    <span>Generate Invoices Now</span>
                </button>
            </div>
        </form>
    </div>

    <section class="panel p-5 sm:p-6 self-start" aria-labelledby="h-runs">
        <h2 id="h-runs" class="mb-3 font-semibold text-ink">Recent generations</h2>
        @if ($runs->isEmpty())
            <p class="text-sm text-muted">None yet.</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($runs as $run)
                    <li class="py-2.5">
                        <a href="{{ route('admin.fees.invoices.runs.show', $run) }}" class="font-medium text-link hover:underline">{{ $run->periodLabel() }} · {{ $run->schoolClass?->label() ?? 'Whole school' }}</a>
                        <span class="block text-xs text-muted">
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
