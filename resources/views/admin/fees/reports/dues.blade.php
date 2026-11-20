@extends('layouts.admin')

@section('title', 'Outstanding Fee Dues Report')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Outstanding Dues']]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Outstanding Fee Dues</h1>
            <p class="text-sm text-muted">Summary and student list of all unpaid and partially paid fee invoices.</p>
        </div>
        <div>
            <a href="{{ route('admin.fees.reports.dues', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-secondary">
                <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    @include('admin.fees._nav')

    {{-- Total Due Banner --}}
    <div class="panel p-5 mb-6 flex flex-wrap items-center justify-between gap-4 bg-amber-50/50 border-amber-200">
        <div>
            <span class="block text-xs font-semibold uppercase tracking-wider text-amber-800">Total Outstanding Balance</span>
            <span class="mt-1 block text-3xl font-extrabold text-amber-900">Rs {{ \App\Services\Fees\Money::format($totalDue) }}</span>
            <span class="text-xs text-amber-700">Across active unpaid invoices</span>
        </div>
        <div class="text-right">
            <span class="text-sm font-semibold text-ink">{{ $invoices->total() }} unpaid invoice records</span>
        </div>
    </div>

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.reports.dues') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-60 flex-1">
                <input type="search" name="q" value="{{ $q }}" placeholder="Search student name or admission number..." class="form-input w-full">
            </div>
            <div class="w-auto">
                <select name="class" class="form-input w-auto">
                    <option value="">All classes</option>
                    @foreach ($classes as $id => $label)
                        <option value="{{ $id }}" @selected($classId == $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($q !== '' || $classId)
                <a href="{{ route('admin.fees.reports.dues') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>
    </div>

    @if ($invoices->isEmpty())
        <x-admin.empty title="No outstanding dues found" icon="check-badge">
            No students have overdue invoices matching your filter criteria.
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Admission No</th>
                            <th scope="col" class="px-4 py-3">Student Name</th>
                            <th scope="col" class="px-4 py-3">Class</th>
                            <th scope="col" class="px-4 py-3">Invoice No</th>
                            <th scope="col" class="px-4 py-3">Due Date</th>
                            <th scope="col" class="px-4 py-3 text-right">Fee (Rs)</th>
                            <th scope="col" class="px-4 py-3 text-right">Fine (Rs)</th>
                            <th scope="col" class="px-4 py-3 text-right">Paid (Rs)</th>
                            <th scope="col" class="px-4 py-3 text-right">Due Balance</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($invoices as $inv)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-medium text-ink">{{ $inv->student?->admission_no }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $inv->student?->fullName() }}</td>
                                <td class="px-4 py-3 text-muted">{{ $inv->enrollment?->section?->label() ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    <a href="{{ route('admin.fees.invoices.show', $inv) }}" class="text-link hover:underline">{{ $inv->invoice_no }}</a>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $inv->due_on->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 text-right text-muted">{{ \App\Services\Fees\Money::format($inv->amount) }}</td>
                                <td class="px-4 py-3 text-right text-muted">
                                    {{ $inv->fine > 0 ? \App\Services\Fees\Money::format($inv->fine) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ \App\Services\Fees\Money::format($inv->paid) }}</td>
                                <td class="px-4 py-3 text-right font-bold text-amber-700">
                                    Rs {{ \App\Services\Fees\Money::format($inv->balance() + $inv->fine) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.collect', $inv->student) }}" class="btn btn-primary text-xs">Collect</a>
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
