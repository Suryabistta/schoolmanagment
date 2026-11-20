@extends('layouts.admin')

@section('title', 'Fee Receipts')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Receipts']]" />
@endsection

@section('content')
    <x-admin.page-header title="Fee Receipts" description="All receipts issued at the counter or through online payments." />
    @include('admin.fees._nav')

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.receipts.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-60 flex-1">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search receipt number or student..." class="form-input w-full">
            </div>
            <div class="w-auto">
                <select name="method" class="form-input w-auto">
                    <option value="">All payment methods</option>
                    @foreach (\App\Enums\Fees\PaymentMethod::cases() as $m)
                        <option value="{{ $m->value }}" @selected(($filters['method'] ?? null) === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <select name="state" class="form-input w-auto">
                    <option value="">All states</option>
                    <option value="valid" @selected(($filters['state'] ?? null) === 'valid')>Valid</option>
                    <option value="pending" @selected(($filters['state'] ?? null) === 'pending')>Pending approval (Bank)</option>
                    <option value="cancelled" @selected(($filters['state'] ?? null) === 'cancelled')>Cancelled</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.fees.receipts.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>
    </div>

    @if ($receipts->isEmpty())
        <x-admin.empty title="No receipts found" icon="document-text">
            No fee receipts match your search or filter criteria.
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Receipt No</th>
                            <th scope="col" class="px-4 py-3">Student</th>
                            <th scope="col" class="px-4 py-3">Date</th>
                            <th scope="col" class="px-4 py-3">Method</th>
                            <th scope="col" class="px-4 py-3 text-right">Amount (Rs)</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($receipts as $receipt)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-bold text-ink">
                                    <a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="text-link hover:underline">{{ $receipt->receipt_no }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-ink">{{ $receipt->student?->fullName() ?? 'Deleted student' }}</span>
                                    <span class="block text-xs font-mono text-muted">{{ $receipt->student?->admission_no }}</span>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $receipt->paid_on->format('Y-m-d') }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium uppercase text-slate-700">{{ $receipt->method }}</span>
                                    @if ($receipt->reference)
                                        <span class="block text-xs text-muted truncate max-w-32">{{ $receipt->reference }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($receipt->amount) }}</td>
                                <td class="px-4 py-3">
                                    @if ($receipt->status === 'cancelled')
                                        <span class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700">Cancelled</span>
                                    @elseif ($receipt->approval === 'pending')
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Pending approval</span>
                                    @elseif ($receipt->approval === 'rejected')
                                        <span class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-700">Rejected</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Valid</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="text-link hover:underline text-xs">View / Print</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($receipts->hasPages())
                <div class="border-t border-line px-4 py-3">{{ $receipts->links() }}</div>
            @endif
        </div>
    @endif
@endsection
