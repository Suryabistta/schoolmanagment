@extends('layouts.admin')

@section('title', __('Receipt :number', ['number' => $payment->receipt_no]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Receipts'), 'url' => route('admin.fees.receipts.index')], ['label' => $payment->receipt_no]]" />
@endsection

@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    $atReceipt = $payment->allocations->where('from_advance', false);
    $laterFromAdvance = $payment->allocations->where('from_advance', true);
    $canAdminister = auth()->user()->can('administer-fees');
    $showAdvance = $payment->creditEntries->isNotEmpty() || $advanceBalance > 0;
    $callout = 'mt-5 rounded-(--radius-control) border px-4 py-3 text-center text-sm font-medium';
@endphp

@section('content')
    <x-admin.page-header :title="__('Receipt #:number', ['number' => $payment->receipt_no])" :description="__('Issued on :date', ['date' => \App\Support\NepaliDate::format($payment->paid_on)]).' · '.__('Fiscal Year :year', ['year' => $payment->fiscal_year])">
        {{-- Opens the print page; the paper chosen is remembered for this collector's own printer (the school's default is in fee settings). --}}
        <form method="POST" action="{{ route('admin.fees.receipts.paper', $payment) }}" class="flex items-center gap-2" target="_blank">
            @csrf
            <label for="paper" class="sr-only">{{ __('Paper') }}</label>
            <select id="paper" name="paper" class="form-select w-40">
                @foreach ($papers as $value => $label)
                    <option value="{{ $value }}" @selected($paper->value === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary"><x-heroicon-o-printer class="size-4" aria-hidden="true" /> {{ __('Print Receipt') }}</button>
        </form>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <article class="card p-5 sm:p-8" aria-label="{{ __('FEE RECEIPT') }}">
            <header class="border-b border-line pb-4 text-center">
                <h2 class="text-lg font-semibold text-ink">{{ setting('school_name') ?: current_school()->name }}</h2>
                @php $contact = collect([setting('address'), filled(setting('phone')) ? __('Tel: :phone', ['phone' => setting('phone')]) : null])->filter()->implode(' · '); @endphp
                @if ($contact !== '')
                    <p class="mt-0.5 text-xs text-muted">{{ $contact }}</p>
                @endif
                <span class="badge badge-neutral mt-3">{{ __('FEE RECEIPT') }}</span>
            </header>

            <dl class="mt-5 grid grid-cols-1 gap-x-8 gap-y-1.5 text-sm sm:grid-cols-2">
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Receipt No:') }}</dt><dd class="font-medium tabular-nums text-ink">{{ $payment->receipt_no }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Student:') }}</dt><dd class="text-right font-medium text-ink">{{ $payment->student?->fullName() }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="shrink-0 text-muted">{{ __('Date:') }}</dt><dd class="text-right font-medium text-ink">{{ \App\Support\NepaliDate::format($payment->paid_on, 'both') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('Admission No:') }}</dt><dd class="font-medium tabular-nums text-ink">{{ $payment->student?->admission_no }}</dd></div>
                <div class="flex justify-between gap-3 sm:col-start-2"><dt class="text-muted">{{ __('Class:') }}</dt><dd class="font-medium text-ink">{{ $payment->student?->currentEnrollment?->section?->label() ?? '—' }}</dd></div>
            </dl>

            @if ($payment->isTest())
                <div class="{{ $callout }} border-amber-300 bg-amber-50 text-amber-900" role="alert">
                    {{ __('TEST PAYMENT: made through the gateway\'s sandbox. No real money was received; it is left out of every collection total.') }}
                </div>
            @endif

            @if ($payment->status === 'cancelled')
                <div class="{{ $callout }} border-red-200 bg-red-50 text-red-800">
                    {{ __('CANCELLED on :date by :name. Reason: :reason', ['date' => \App\Support\NepaliDate::format($payment->cancelled_at, withTime: true), 'name' => $payment->canceller?->name, 'reason' => $payment->cancel_reason]) }}
                </div>
            @elseif ($payment->approval === 'pending')
                <div class="{{ $callout }} border-amber-200 bg-amber-50 text-amber-900">
                    {{ __('PENDING APPROVAL (:method awaiting verification by a school admin)', ['method' => $payment->method->shortLabel()]) }}
                    <span class="mt-0.5 block font-normal">{{ __('The split below is a preview: on approval it is worked out again against the dues at that time.') }}</span>
                </div>
            @elseif ($payment->approval === 'rejected')
                <div class="{{ $callout }} border-red-200 bg-red-50 text-red-800">
                    {{ __('REJECTED (:method rejected by a school admin)', ['method' => $payment->method->shortLabel()]) }}
                </div>
            @endif

            <table class="mt-6 w-full text-left text-sm">
                <thead class="border-b border-line text-xs text-muted">
                    <tr>
                        <th scope="col" class="py-2.5 pr-3 font-medium">{{ __('Description / Invoice') }}</th>
                        <th scope="col" class="hidden px-3 py-2.5 text-right font-medium sm:table-cell">{{ __('Fee Allocated') }}</th>
                        <th scope="col" class="hidden px-3 py-2.5 text-right font-medium sm:table-cell">{{ __('Fine') }}</th>
                        <th scope="col" class="py-2.5 pl-3 text-right font-medium">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @foreach ($atReceipt as $allocation)
                        <tr>
                            <td class="py-2.5 pr-3 text-ink">
                                {{ $allocation->invoice?->periodLabel() }} <span class="text-muted">· {{ $allocation->invoice?->invoice_no }}</span>
                                @if ($allocation->fine > 0)<span class="block text-xs text-muted sm:hidden">{{ __('incl. late fine :amount', ['amount' => $money($allocation->fine)]) }}</span>@endif
                            </td>
                            <td class="hidden px-3 py-2.5 text-right whitespace-nowrap tabular-nums sm:table-cell">{{ $money($allocation->amount - $allocation->fine) }}</td>
                            <td class="hidden px-3 py-2.5 text-right whitespace-nowrap tabular-nums text-muted sm:table-cell">{{ $allocation->fine > 0 ? $money($allocation->fine) : '—' }}</td>
                            <td class="py-2.5 pl-3 text-right font-medium whitespace-nowrap tabular-nums text-ink">{{ $money($allocation->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <dl class="space-y-1.5 border-t border-line pt-3 text-sm">
                @if ($payment->hasExcess())
                    <div class="flex items-baseline justify-between gap-4">
                        <dt class="text-muted">{{ __('Kept as advance (pays the next invoices):') }}</dt>
                        <dd class="font-medium whitespace-nowrap tabular-nums text-ink">{{ $money($payment->unallocated) }}</dd>
                    </div>
                @endif
                <div class="flex items-baseline justify-between gap-4">
                    <dt class="font-semibold text-ink">{{ __('Total Amount Received:') }}</dt>
                    <dd class="text-base font-semibold whitespace-nowrap tabular-nums text-ink">{{ $money($payment->amount) }}</dd>
                </div>
            </dl>
            <p class="mt-2 text-sm text-ink"><span class="text-muted">{{ __('In words:') }}</span> {{ \App\Services\Fees\Money::inWords($payment->amount) }}</p>

            <footer class="mt-6 flex flex-wrap justify-between gap-6 border-t border-line pt-4 text-sm">
                <dl class="space-y-1">
                    <div><dt class="inline text-muted">{{ __('Payment Mode:') }}</dt> <dd class="inline font-medium text-ink">{{ $payment->method->label() }}</dd></div>
                    @if ($payment->reference)
                        <div><dt class="inline text-muted">{{ __('Reference:') }}</dt> <dd class="inline font-medium text-ink">{{ $payment->reference }}</dd></div>
                    @endif
                    @if ($payment->tendered)
                        <div class="text-muted">{{ __('Tendered:') }} <span class="tabular-nums text-ink">{{ $money($payment->tendered) }}</span> · {{ __('Change:') }} <span class="tabular-nums text-ink">{{ $money($payment->change()) }}</span></div>
                    @endif
                    <div><dt class="inline text-muted">{{ __('Received By:') }}</dt> <dd class="inline font-medium text-ink">{{ $payment->receiver?->name ?? __('Online Payment') }}</dd></div>
                </dl>
                <div class="mt-auto w-48 border-t border-slate-400 pt-1 text-center text-xs text-muted">{{ __('Authorized Signature') }}</div>
            </footer>
        </article>

        @if ($showAdvance || ($canAdminister && $payment->status === 'valid'))
            <aside class="space-y-6">
                @if ($canAdminister && $payment->status === 'valid' && $payment->approval === 'pending')
                    <section class="card p-5" aria-labelledby="h-review">
                        <h2 id="h-review" class="card-title flex items-center gap-2">{{ __('Review :method', ['method' => $payment->method->shortLabel()]) }} <span class="badge badge-warning">{{ __('Pending approval') }}</span></h2>
                        <p class="mt-1 text-sm text-muted">{{ match ($payment->method) {
                            \App\Enums\Fees\PaymentMethod::Cheque => __('Approve cheque :reference once it has cleared into the school\'s bank account.', ['reference' => $payment->reference]),
                            \App\Enums\Fees\PaymentMethod::Qr => __('Check transaction :reference in the school\'s merchant account before approving.', ['reference' => $payment->reference]),
                            default => __('Verify voucher reference :reference against school bank account.', ['reference' => $payment->reference]),
                        } }}</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.fees.receipts.approve', $payment) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary"><x-heroicon-o-check class="size-4" aria-hidden="true" /> {{ __('Approve') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.fees.receipts.reject', $payment) }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary text-red-700">{{ __('Reject') }}</button>
                            </form>
                        </div>
                    </section>
                @endif

                @if ($showAdvance)
                    <section class="card p-5" aria-labelledby="h-receipt-advance">
                        <h2 id="h-receipt-advance" class="card-title">{{ __('Advance') }}</h2>
                        <p class="mt-1 text-sm text-muted">{!! __(':name holds :amount as advance now.', ['name' => e($payment->student?->fullName()), 'amount' => '<strong class="font-semibold text-ink">'.e($money($advanceBalance)).'</strong>']) !!}</p>
                        @if ($payment->creditEntries->isNotEmpty())
                            <ul class="mt-3 divide-y divide-line-soft border-t border-line-soft text-sm">
                                @foreach ($payment->creditEntries as $entry)
                                    <li class="flex items-start justify-between gap-3 py-2.5">
                                        <span class="min-w-0 text-ink">
                                            {{ $entry->type->label() }}
                                            <span class="block text-xs text-muted">{{ \App\Support\NepaliDate::format($entry->entry_on) }}@if ($entry->invoice) · {{ $entry->invoice->invoice_no }}, {{ $entry->invoice->periodLabel() }}@endif</span>
                                        </span>
                                        <span class="font-medium whitespace-nowrap tabular-nums text-ink">{{ $entry->amount > 0 ? '+' : '−' }}{{ $money(abs($entry->amount)) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($laterFromAdvance->isNotEmpty())
                            <p class="mt-3 text-xs text-muted">{{ __('Applied later from this receipt\'s advance: :invoices.', ['invoices' => $laterFromAdvance->map(fn ($a) => $a->invoice?->invoice_no)->filter()->implode(', ')]) }}</p>
                        @endif
                    </section>
                @endif

                @if ($canAdminister && $payment->status === 'valid')
                    <section class="card p-5" x-data="{ open: false }" aria-labelledby="h-cancel-receipt">
                        <h2 id="h-cancel-receipt" class="sr-only">{{ __('Cancel this receipt...') }}</h2>
                        <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="link-action text-red-700">{{ __('Cancel this receipt...') }}</button>
                        <div x-show="open" x-cloak x-transition:enter.opacity.duration.150ms class="mt-4 border-t border-line-soft pt-4">
                            <form method="POST" action="{{ route('admin.fees.receipts.cancel', $payment) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <label for="reason" class="form-label required">{{ __('Reason for cancellation') }}</label>
                                    <input type="text" id="reason" name="reason" class="form-input" placeholder="{{ __('e.g. Wrong student selected or duplicate entry') }}" required minlength="5">
                                    <p class="form-help">{{ __('The invoices this receipt paid (also through its advance) become due again, and what is left of its advance is taken back.') }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-danger">{{ __('Confirm Cancellation') }}</button>
                                    <button type="button" @click="open = false" class="btn btn-ghost">{{ __('Cancel') }}</button>
                                </div>
                            </form>
                        </div>
                    </section>
                @endif
            </aside>
        @endif
    </div>
@endsection
