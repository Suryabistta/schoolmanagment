@extends('layouts.admin')

@section('title', 'One-off Charges')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'One-off charges']]" />
@endsection

@section('content')
    <x-admin.page-header title="One-off Charges" description="Exam form fee, uniform, tour, fine… for one student or a whole section. Each charge shows in the student's dues and is collected like any invoice." />
    @include('admin.fees._nav')

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="panel p-5 sm:p-6 self-start" aria-labelledby="h-add-charge">
            <h2 id="h-add-charge" class="mb-4 font-semibold text-ink">Add a charge</h2>
            @if (! $hasYear)
                <p class="text-sm text-muted">Set the current academic year first.</p>
            @elseif ($heads === [])
                <p class="text-sm text-muted">Create a fee head first (<a href="{{ route('admin.fees.heads.create') }}" class="text-link hover:underline">Fee heads</a>), e.g. "Exam form fee" (one-time).</p>
            @else
                <form method="POST" action="{{ route('admin.fees.charges.store') }}" class="space-y-4" x-data="{ target: @js(old('target', 'student')) }">
                    @csrf
                    <fieldset>
                        <legend class="form-label">Charge <span class="text-red-600" aria-hidden="true">*</span></legend>
                        <div class="flex gap-4 text-sm">
                            <label class="inline-flex items-center gap-1.5"><input type="radio" name="target" value="student" x-model="target"> One student</label>
                            <label class="inline-flex items-center gap-1.5"><input type="radio" name="target" value="section" x-model="target"> A whole section</label>
                        </div>
                        @error('target') <p class="form-error">{{ $message }}</p> @enderror
                    </fieldset>

                    <div x-show="target === 'student'">
                        <x-admin.field name="admission_no" label="Admission no." placeholder="e.g. 2083-0001" class="font-mono" />
                    </div>
                    <div x-show="target === 'section'" x-cloak>
                        <x-admin.select name="section_id" label="Section" :options="$sections" placeholder="Choose" help="Every active student of the section this academic year." />
                    </div>

                    <x-admin.select name="fee_head_id" label="Fee head" :options="$heads" required />
                    <x-admin.field name="charge_amount" label="Amount per student (Rs)" inputmode="decimal" required />
                    <div class="grid grid-cols-2 gap-3">
                        <x-admin.select name="bs_month" label="BS month" :options="$months" :value="$bsMonth" required />
                        <x-admin.field name="bs_year" type="number" label="BS year" :value="$bsYear" min="2070" max="2100" required />
                    </div>
                    <x-admin.date-field name="due_on" label="Due date" help="Optional: by default the month's due day (not before today)." />
                    <x-admin.field name="note" label="Note" maxlength="100" placeholder="e.g. Pokhara educational tour" />

                    <button type="submit" class="btn btn-primary w-full" onclick="return confirm('Add this charge?')">Add charge</button>
                </form>
            @endif
        </section>

        <section class="panel overflow-hidden lg:col-span-2" aria-labelledby="h-charges">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-4">
                <h2 id="h-charges" class="font-semibold text-ink">Charges</h2>
                <form method="GET" action="{{ route('admin.fees.charges.index') }}" class="flex items-center gap-2" role="search">
                    <label for="charge-q" class="sr-only">Search charges by student, invoice number or description</label>
                    <input type="search" id="charge-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="50" placeholder="Student, invoice no or description" class="form-input w-56 text-sm">
                    <button type="submit" class="btn btn-secondary text-sm">Search</button>
                </form>
            </div>
            @if ($charges->isEmpty())
                <p class="p-5 text-sm text-muted">No one-off charges yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3">Invoice</th>
                                <th scope="col" class="px-4 py-3">Student</th>
                                <th scope="col" class="px-4 py-3">Charge</th>
                                <th scope="col" class="px-4 py-3">Due</th>
                                <th scope="col" class="px-4 py-3 text-right">Amount</th>
                                <th scope="col" class="px-4 py-3">Status</th>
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
                                        @if ($charge->creator)<span class="block text-xs">Added by {{ $charge->creator->name }}</span>@endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-muted">{{ \App\Support\NepaliDate::format($charge->due_on) }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-ink">{{ \App\Services\Fees\Money::format($charge->amount) }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $charge->status->badgeClasses() }}">{{ $charge->status->label() }}</span></td>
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
