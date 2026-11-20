@extends('layouts.admin')

@section('title', 'Fee Invoices')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Invoices']]" />
@endsection

@section('content')
    <x-admin.page-header title="Fee Invoices" description="Monthly generated fee bills per student.">
        <a href="{{ route('admin.fees.invoices.create') }}" class="btn btn-primary">
            <x-heroicon-o-plus class="size-4" aria-hidden="true" />
            <span>Generate Invoices</span>
        </a>
    </x-admin.page-header>

    @include('admin.fees._nav')

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.invoices.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-60 flex-1">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search invoice number or student..." class="form-input w-full">
            </div>
            <div class="w-auto">
                <select name="status" class="form-input w-auto">
                    <option value="">All payment statuses</option>
                    @foreach (\App\Enums\Fees\InvoiceStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? null) === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <select name="class" class="form-input w-auto">
                    <option value="">All classes</option>
                    @foreach ($classes as $id => $label)
                        <option value="{{ $id }}" @selected(($filters['class'] ?? null) == $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <select name="month" class="form-input w-auto">
                    <option value="">All BS months</option>
                    @foreach (\App\Services\Fees\BsCalendar::MONTHS as $mNum => $mName)
                        <option value="{{ $mNum }}" @selected(($filters['month'] ?? null) == $mNum)>{{ $mName }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.fees.invoices.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>
    </div>

    @if ($invoices->isEmpty())
        <x-admin.empty title="No invoices found" icon="document-text">
            No fee invoices match your search or filter criteria. Click "Generate Invoices" to create bills for a month.
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Invoice No</th>
                            <th scope="col" class="px-4 py-3">Student</th>
                            <th scope="col" class="px-4 py-3">Class</th>
                            <th scope="col" class="px-4 py-3">Period</th>
                            <th scope="col" class="px-4 py-3">Due Date</th>
                            <th scope="col" class="px-4 py-3 text-right">Amount (Rs)</th>
                            <th scope="col" class="px-4 py-3 text-right">Balance Due</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($invoices as $inv)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-bold text-ink">
                                    <a href="{{ route('admin.fees.invoices.show', $inv) }}" class="text-link hover:underline">{{ $inv->invoice_no }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-ink">{{ $inv->student?->fullName() }}</span>
                                    <span class="block text-xs font-mono text-muted">{{ $inv->student?->admission_no }}</span>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $inv->enrollment?->section?->label() ?? '—' }}</td>
                                <td class="px-4 py-3 text-muted">{{ \App\Services\Fees\BsCalendar::monthName($inv->bs_month) }} {{ $inv->bs_year }}</td>
                                <td class="px-4 py-3 text-muted text-xs">{{ $inv->due_on->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 text-right font-medium text-ink">{{ \App\Services\Fees\Money::format($inv->amount) }}</td>
                                <td class="px-4 py-3 text-right font-bold {{ $inv->balance() > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    Rs {{ \App\Services\Fees\Money::format($inv->balance() + $inv->fine) }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($inv->status === 'paid')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Paid</span>
                                    @elseif ($inv->status === 'partial')
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Partial</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Unpaid</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.invoices.show', $inv) }}" class="text-link hover:underline text-xs">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($invoices->hasPages())
                <div class="border-t border-line px-4 py-3">{{ $invoices->links() }}</div>
            @endif
        </div>
    @endif
@endsection
