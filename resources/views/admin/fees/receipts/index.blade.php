@extends('layouts.admin')

@section('title', __('Fee Receipts'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Receipts')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Receipts')" :description="__('All receipts issued at the counter or through online payments.')" />
    @include('admin.fees._nav')

    @if ($onlineToCheck->isNotEmpty())
        <section class="panel mb-6 overflow-hidden border-amber-300" aria-labelledby="h-online-check">
            <div class="border-b border-line bg-amber-50 p-4">
                <h2 id="h-online-check" class="font-semibold text-amber-900 text-sm">{{ __('Online payments to check (:count)', ['count' => $onlineToCheck->count()]) }}</h2>
                <p class="text-xs text-amber-800">{{ __('No receipt was issued for these. "Review": the gateway confirmed a different amount than expected, so nothing was settled; check the transaction with the gateway before refunding or recording it. "Unconfirmed": still not confirmed after a day.') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('Started') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Student') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Gateway / Reference') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('Expected') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('State') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($onlineToCheck as $online)
                            <tr>
                                <td class="px-4 py-2 text-xs text-muted">{{ \App\Support\NepaliDate::format($online->created_at, withTime: true) }}</td>
                                <td class="px-4 py-2">
                                    <span class="font-medium text-ink">{{ $online->student?->fullName() ?? __('Deleted student') }}</span>
                                    <span class="block text-xs font-mono text-muted">{{ $online->student?->admission_no }}</span>
                                </td>
                                <td class="px-4 py-2 text-xs">
                                    <span class="font-medium text-ink">{{ \App\Enums\Fees\PaymentMethod::tryFrom($online->gateway)?->label() ?? $online->gateway }}</span>
                                    @if ($online->isTest()) <span class="font-bold text-amber-800">{{ __('TEST') }}</span> @endif
                                    <span class="block font-mono text-muted">{{ $online->transaction_uuid }}</span>
                                    @if ($online->gateway_txn) <span class="block font-mono text-muted">{{ __('Gateway: :reference', ['reference' => $online->gateway_txn]) }}</span> @endif
                                </td>
                                <td class="px-4 py-2 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($online->amount) }}</td>
                                <td class="px-4 py-2 text-xs">
                                    <span class="badge bg-amber-50 text-amber-800">{{ $online->status === 'review' ? __('Review') : __('Unconfirmed') }}</span>
                                    @if ($online->status_note) <span class="block mt-1 text-muted">{{ $online->status_note }}</span> @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.receipts.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="min-w-60 flex-1">
                <label for="receipt-q" class="sr-only">{{ __('Search receipt number or student') }}</label>
                <input type="search" id="receipt-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search receipt number or student...') }}" class="form-input w-full">
            </div>
            <div class="w-auto">
                <label for="receipt-method" class="sr-only">{{ __('Payment method') }}</label>
                <select id="receipt-method" name="method" class="form-input w-auto">
                    <option value="">{{ __('All payment methods') }}</option>
                    @foreach (\App\Enums\Fees\PaymentMethod::cases() as $m)
                        <option value="{{ $m->value }}" @selected(($filters['method'] ?? null) === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <label for="receipt-state" class="sr-only">{{ __('Receipt state') }}</label>
                <select id="receipt-state" name="state" class="form-input w-auto">
                    <option value="">{{ __('All states') }}</option>
                    <option value="valid" @selected(($filters['state'] ?? null) === 'valid')>{{ __('Valid') }}</option>
                    <option value="pending" @selected(($filters['state'] ?? null) === 'pending')>{{ __('Pending approval (Bank)') }}</option>
                    <option value="cancelled" @selected(($filters['state'] ?? null) === 'cancelled')>{{ __('Cancelled') }}</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Filter') }}</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.fees.receipts.index') }}" class="btn btn-secondary">{{ __('Reset') }}</a>
            @endif
        </form>
    </div>

    @if ($receipts->isEmpty())
        <x-admin.empty :title="__('No receipts found')" icon="document-text">
            {{ __('No fee receipts match your search or filter criteria.') }}
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('Receipt No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Student') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Date') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Method') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($receipts as $receipt)
                            <tr class="hover:bg-surface/50">
                                <td class="px-4 py-3 font-mono font-bold text-ink">
                                    <a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="text-link hover:underline">{{ $receipt->receipt_no }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-ink">{{ $receipt->student?->fullName() ?? __('Deleted student') }}</span>
                                    <span class="block text-xs font-mono text-muted">{{ $receipt->student?->admission_no }}</span>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ \App\Support\NepaliDate::format($receipt->paid_on) }}</td>
                                <td class="px-4 py-3">
                                    <span class="badge bg-slate-100 text-slate-700">{{ $receipt->method->shortLabel() }}</span>
                                    @if ($receipt->reference)
                                        <span class="block text-xs text-muted truncate max-w-32">{{ $receipt->reference }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($receipt->amount) }}</td>
                                <td class="px-4 py-3">
                                    @if ($receipt->status === 'cancelled')
                                        <span class="badge bg-rose-50 text-rose-700">{{ __('Cancelled') }}</span>
                                    @elseif ($receipt->approval === 'pending')
                                        <span class="badge bg-amber-50 text-amber-800">{{ __('Pending approval') }}</span>
                                    @elseif ($receipt->approval === 'rejected')
                                        <span class="badge bg-rose-50 text-rose-700">{{ __('Rejected') }}</span>
                                    @else
                                        <span class="badge bg-emerald-50 text-emerald-800">{{ __('Valid') }}</span>
                                    @endif
                                    @include('admin.fees.receipts._flags', ['receipt' => $receipt])
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="text-link hover:underline text-xs">{{ __('View / Print') }}</a>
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
