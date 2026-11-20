@extends('layouts.admin')

@section('title', 'Fee Discounts & Scholarships')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Discounts']]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Discounts & Scholarships: {{ $year?->name ?? 'No academic year' }}</h1>
            <p class="text-sm text-muted">Grant individual student fee concessions or scholarships. Applies to subsequent invoice generations.</p>
        </div>
        <form method="GET" action="{{ route('admin.fees.discounts.index') }}" class="flex items-center gap-2">
            <label for="year-select" class="text-xs font-medium text-muted">Academic Year:</label>
            <select id="year-select" name="year" onchange="this.form.submit()" class="form-input w-auto text-sm">
                @foreach ($years as $id => $name)
                    <option value="{{ $id }}" @selected($year?->id == $id)>{{ $name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @include('admin.fees._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Add Discount Form (1 Col) --}}
        <div>
            <section class="panel p-5 sm:p-6" aria-labelledby="h-add-discount">
                <h2 id="h-add-discount" class="font-semibold text-ink mb-4">Add Discount / Scholarship</h2>
                <form method="POST" action="{{ route('admin.fees.discounts.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $year?->id }}">

                    <div>
                        <label for="admission_no" class="form-label">Student Admission No. <span class="text-red-500">*</span></label>
                        <input type="text" id="admission_no" name="admission_no" value="{{ old('admission_no') }}" placeholder="e.g. 2083-0001" class="form-input font-mono" required>
                        @error('admission_no') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="kind" class="form-label">Concession Kind <span class="text-red-500">*</span></label>
                        <select id="kind" name="kind" class="form-input" required>
                            @foreach (\App\Models\Fees\FeeDiscount::KINDS as $key => $label)
                                <option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('kind') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fee_head_id" class="form-label">Target Fee Head</label>
                        <select id="fee_head_id" name="fee_head_id" class="form-input">
                            <option value="">Whole Invoice (All heads)</option>
                            @foreach ($heads as $id => $name)
                                <option value="{{ $id }}" @selected(old('fee_head_id') == $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('fee_head_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3" x-data="{ type: '{{ old('type', 'percent') }}' }">
                        <div>
                            <label for="type" class="form-label">Calculation <span class="text-red-500">*</span></label>
                            <select id="type" name="type" x-model="type" class="form-input" required>
                                <option value="percent">Percentage (%)</option>
                                <option value="fixed">Fixed (Rs)</option>
                            </select>
                        </div>
                        <div>
                            <label for="value" class="form-label">Value <span class="text-red-500">*</span></label>
                            <input type="text" id="value" name="value" value="{{ old('value') }}" :placeholder="type === 'percent' ? 'e.g. 25' : 'e.g. 500'" class="form-input" required>
                            @error('value') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="reason" class="form-label">Reason / Justification</label>
                        <input type="text" id="reason" name="reason" value="{{ old('reason') }}" placeholder="e.g. Sibling discount or Merit scholarship" class="form-input">
                        @error('reason') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-full">Save Concession</button>
                </form>
            </section>
        </div>

        {{-- Discounts List Table (2 Cols) --}}
        <div class="lg:col-span-2">
            <section class="panel p-5 sm:p-6" aria-labelledby="h-list">
                <h2 id="h-list" class="font-semibold text-ink mb-4">Active Concessions ({{ $discounts->count() }})</h2>

                @if ($discounts->isEmpty())
                    <p class="text-sm text-muted">No student discounts or scholarships assigned for {{ $year?->name }}.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                                <tr>
                                    <th scope="col" class="py-2.5">Student</th>
                                    <th scope="col" class="py-2.5">Kind</th>
                                    <th scope="col" class="py-2.5">Fee Head</th>
                                    <th scope="col" class="py-2.5 text-right">Value</th>
                                    <th scope="col" class="py-2.5">Reason</th>
                                    <th scope="col" class="py-2.5 text-right">Action</th>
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
                                            <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium capitalize text-slate-700">{{ $d->kind }}</span>
                                        </td>
                                        <td class="py-2.5 text-muted">{{ $d->feeHead?->name ?? 'Whole Invoice' }}</td>
                                        <td class="py-2.5 text-right font-bold text-ink">
                                            @if ($d->type === 'percent')
                                                {{ $d->value }}%
                                            @else
                                                Rs {{ \App\Services\Fees\Money::format($d->value) }}
                                            @endif
                                        </td>
                                        <td class="py-2.5 text-xs text-muted">{{ $d->reason ?? '—' }}</td>
                                        <td class="py-2.5 text-right">
                                            <form method="POST" action="{{ route('admin.fees.discounts.destroy', $d) }}" onsubmit="return confirm('Remove this concession?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-medium">Remove</button>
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
