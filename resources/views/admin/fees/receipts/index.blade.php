@extends('layouts.admin')

@section('title', __('Fee Receipts'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Receipts')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Fee Receipts')" :description="__('All receipts issued at the counter or through online payments.')" />

    @if ($onlineToCheck->isNotEmpty())
        <section class="card table-stack relative mb-6" aria-labelledby="h-online-check">
            <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0">
                <div class="min-w-0">
                    <h2 id="h-online-check" class="card-title">{{ __('Online payments to check (:count)', ['count' => $onlineToCheck->count()]) }}</h2>
                    <p class="card-subtitle max-w-4xl">{{ __('No receipt was issued for these. "Review": the gateway confirmed a different amount than expected, so nothing was settled; check the transaction with the gateway before refunding or recording it. "Unconfirmed": still not confirmed after a day.') }}</p>
                    @cannot('administer-fees')
                        <p class="card-subtitle">{{ __('A school admin can check these again, settle them or mark them failed.') }}</p>
                    @endcannot
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Started') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Student') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Gateway / Reference') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Expected') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('State') }}</th>
                            @can('administer-fees')
                                <th scope="col" class="px-5 py-3 font-medium">{{ __('Action') }}</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($onlineToCheck as $online)
                            <tr class="align-top">
                                <td class="px-5 py-3 text-xs text-muted">{{ \App\Support\NepaliDate::format($online->created_at, withTime: true) }}</td>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-ink">{{ $online->student?->fullName() ?? __('Deleted student') }}</span>
                                    <span class="block text-xs text-muted tabular-nums">{{ $online->student?->admission_no }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-ink">{{ \App\Enums\Fees\PaymentMethod::tryFrom($online->gateway)?->label() ?? $online->gateway }}</span>
                                    @if ($online->isTest()) <span class="badge badge-warning font-semibold">{{ __('TEST') }}</span> @endif
                                    <span class="block font-mono text-xs break-all text-muted">{{ $online->transaction_uuid }}</span>
                                    @if ($online->gateway_txn) <span class="block font-mono text-xs text-muted">{{ __('Gateway: :reference', ['reference' => $online->gateway_txn]) }}</span> @endif
                                </td>
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ \App\Services\Fees\Money::format($online->amount) }}</td>
                                <td class="px-5 py-3">
                                    <span class="badge badge-warning">{{ $online->status === 'review' ? __('Review') : __('Unconfirmed') }}</span>
                                    @if ($online->status_note) <span class="mt-1 block text-xs text-muted">{{ $online->status_note }}</span> @endif
                                </td>
                                @can('administer-fees')
                                    @php $rowErrors = $errors->getBag(\App\Http\Controllers\Admin\Fees\OnlinePaymentController::errorBag($online)); @endphp
                                    <td class="px-5 py-3" x-data="{ open: @js($rowErrors->any() ? (old('action') === 'fail' ? 'fail' : 'settle') : null) }">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ route('admin.fees.online.recheck', $online) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary btn-sm">{{ __('Check again now') }}</button>
                                            </form>
                                            @if ($online->status === 'review')
                                                <button type="button" class="btn btn-secondary btn-sm" @click="open = open === 'settle' ? null : 'settle'" :aria-expanded="open === 'settle'">{{ __('Settle…') }}</button>
                                            @endif
                                            <button type="button" class="btn btn-secondary btn-sm text-red-700" @click="open = open === 'fail' ? null : 'fail'" :aria-expanded="open === 'fail'">{{ __('Mark failed…') }}</button>
                                        </div>
                                        @if ($online->status === 'review')
                                            <form method="POST" action="{{ route('admin.fees.online.settle', $online) }}" class="mt-3 space-y-3 border-t border-line-soft pt-3 text-left" x-show="open === 'settle'" x-cloak>
                                                @csrf
                                                <input type="hidden" name="action" value="settle">
                                                <p class="text-xs text-muted">{{ __('The gateway is asked again first. The receipt is for the amount it confirms; anything above the dues is kept as advance.') }}</p>
                                                <div>
                                                    <label for="confirmed-{{ $online->id }}" class="form-label required">{{ __('Amount the gateway confirmed (Rs)') }}</label>
                                                    <input type="text" id="confirmed-{{ $online->id }}" name="confirmed_amount" value="{{ old('action') === 'settle' ? old('confirmed_amount') : '' }}" class="form-input" inputmode="decimal" required>
                                                    @if ($rowErrors->has('confirmed_amount')) <p class="form-error">{{ $rowErrors->first('confirmed_amount') }}</p> @endif
                                                </div>
                                                <div>
                                                    <label for="settle-note-{{ $online->id }}" class="form-label required">{{ __('What you checked') }}</label>
                                                    <input type="text" id="settle-note-{{ $online->id }}" name="note" value="{{ old('action') === 'settle' ? old('note') : '' }}" class="form-input" placeholder="{{ __('e.g. Seen in the merchant account') }}" required minlength="5" maxlength="200">
                                                    @if ($rowErrors->has('note') && old('action') === 'settle') <p class="form-error">{{ $rowErrors->first('note') }}</p> @endif
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm">{{ __('Issue receipt') }}</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.fees.online.fail', $online) }}" class="mt-3 space-y-3 border-t border-line-soft pt-3 text-left" x-show="open === 'fail'" x-cloak>
                                            @csrf
                                            <input type="hidden" name="action" value="fail">
                                            <div>
                                                <label for="fail-note-{{ $online->id }}" class="form-label required">{{ __('Reason') }}</label>
                                                <input type="text" id="fail-note-{{ $online->id }}" name="note" value="{{ old('action') === 'fail' ? old('note') : '' }}" class="form-input" placeholder="{{ __('e.g. Payer cancelled; no money reached the school') }}" required minlength="5" maxlength="200">
                                                @if ($rowErrors->has('note') && old('action') === 'fail') <p class="form-error">{{ $rowErrors->first('note') }}</p> @endif
                                            </div>
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('Mark failed') }}</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <form method="GET" action="{{ route('admin.fees.receipts.index') }}" class="toolbar" role="search">
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="receipt-q" class="sr-only">{{ __('Search receipt number or student') }}</label>
            <input type="search" id="receipt-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search receipt number or student...') }}" class="form-input">
        </div>
        <label for="receipt-method" class="sr-only">{{ __('Payment method') }}</label>
        <select id="receipt-method" name="method" class="form-select">
            <option value="">{{ __('All payment methods') }}</option>
            @foreach (\App\Enums\Fees\PaymentMethod::cases() as $m)
                <option value="{{ $m->value }}" @selected(($filters['method'] ?? null) === $m->value)>{{ $m->label() }}</option>
            @endforeach
        </select>
        <label for="receipt-state" class="sr-only">{{ __('Receipt state') }}</label>
        <select id="receipt-state" name="state" class="form-select">
            <option value="">{{ __('All states') }}</option>
            <option value="valid" @selected(($filters['state'] ?? null) === 'valid')>{{ __('Valid') }}</option>
            <option value="pending" @selected(($filters['state'] ?? null) === 'pending')>{{ __('Pending approval') }}</option>
            <option value="cancelled" @selected(($filters['state'] ?? null) === 'cancelled')>{{ __('Cancelled') }}</option>
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('admin.fees.receipts.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($receipts->isEmpty())
        <x-admin.empty :title="__('No receipts found')" icon="document-text">
            {{ __('No fee receipts match your search or filter criteria.') }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Receipt No') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Date') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Method') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Amount') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($receipts as $receipt)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="font-medium tabular-nums text-ink hover:underline">{{ $receipt->receipt_no }}</a>
                    </td>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $receipt->student?->fullName() ?? __('Deleted student') }}</span>
                        <span class="block text-xs text-muted tabular-nums">{{ $receipt->student?->admission_no }}</span>
                    </td>
                    <td class="px-4 py-3 text-muted">{{ \App\Support\NepaliDate::format($receipt->paid_on) }}</td>
                    <td class="px-4 py-3">
                        <span class="text-ink">{{ $receipt->method->shortLabel() }}</span>
                        @if ($receipt->reference)
                            <span class="block max-w-40 truncate text-xs text-muted">{{ $receipt->reference }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ \App\Services\Fees\Money::format($receipt->amount) }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex flex-wrap items-center gap-1.5">
                            @if ($receipt->status === 'cancelled')
                                <span class="badge badge-danger">{{ __('Cancelled') }}</span>
                            @elseif ($receipt->approval === 'pending')
                                <span class="badge badge-warning">{{ __('Pending approval') }}</span>
                            @elseif ($receipt->approval === 'rejected')
                                <span class="badge badge-danger">{{ __('Rejected') }}</span>
                            @else
                                <span class="badge badge-success">{{ __('Valid') }}</span>
                            @endif
                            @include('admin.fees.receipts._flags', ['receipt' => $receipt])
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3"><a href="{{ route('admin.fees.receipts.show', $receipt) }}" class="link-action whitespace-nowrap">{{ __('View / Print') }}</a></div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($receipts->hasPages())
            <div class="mt-6">{{ $receipts->links() }}</div>
        @endif
    @endif
@endsection
