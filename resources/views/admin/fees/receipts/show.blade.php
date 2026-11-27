@extends('layouts.admin')

@section('title', __('Receipt :number', ['number' => $payment->receipt_no]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Receipts'), 'url' => route('admin.fees.receipts.index')], ['label' => $payment->receipt_no]]" />
@endsection

@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    $atReceipt = $payment->allocations->where('from_advance', false);
    $laterFromAdvance = $payment->allocations->where('from_advance', true);
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Receipt #:number', ['number' => $payment->receipt_no]) }}</h1>
            <p class="text-sm text-muted">{{ __('Issued on :date', ['date' => \App\Support\NepaliDate::format($payment->paid_on)]) }} · {{ __('Fiscal Year :year', ['year' => $payment->fiscal_year]) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            {{-- Opens the print page; the paper chosen is remembered for this collector's own printer (the school's default is in fee settings). --}}
            <form method="POST" action="{{ route('admin.fees.receipts.paper', $payment) }}" class="flex flex-wrap items-center gap-2" target="_blank">
                @csrf
                <label for="paper" class="text-xs text-muted">{{ __('Paper') }}</label>
                <select id="paper" name="paper" class="form-input w-auto text-xs">
                    @foreach ($papers as $value => $label)
                        <option value="{{ $value }}" @selected($paper->value === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary">
                    <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                    <span>{{ __('Print Receipt') }}</span>
                </button>
            </form>
            <a href="{{ route('admin.fees.receipts.index') }}" class="btn btn-secondary">{{ __('All receipts') }}</a>
        </div>
    </div>

    <div class="mx-auto max-w-2xl rounded-(--radius-control) border border-line bg-white p-6 shadow-sm sm:p-8">
        <div class="border-b-2 border-line pb-4 text-center">
            <h2 class="text-xl font-bold text-ink">{{ setting('school_name') ?: current_school()->name }}</h2>
            @php $contact = collect([setting('address'), filled(setting('phone')) ? __('Tel: :phone', ['phone' => setting('phone')]) : null])->filter()->implode(' · '); @endphp
            @if ($contact !== '')
                <p class="text-xs text-muted">{{ $contact }}</p>
            @endif
            <div class="mt-2 inline-block rounded-full bg-surface px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-ink">{{ __('FEE RECEIPT') }}</div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-4 text-xs">
            <div>
                <p><span class="text-muted">{{ __('Receipt No:') }}</span> <strong class="font-mono text-ink">{{ $payment->receipt_no }}</strong></p>
                <p><span class="text-muted">{{ __('Date:') }}</span> <strong class="text-ink">{{ \App\Support\NepaliDate::format($payment->paid_on, 'both') }}</strong></p>
            </div>
            <div class="text-right">
                <p><span class="text-muted">{{ __('Student:') }}</span> <strong class="text-ink">{{ $payment->student?->fullName() }}</strong></p>
                <p><span class="text-muted">{{ __('Admission No:') }}</span> <strong class="font-mono text-ink">{{ $payment->student?->admission_no }}</strong></p>
                <p><span class="text-muted">{{ __('Class:') }}</span> <strong class="text-ink">{{ $payment->student?->currentEnrollment?->section?->label() ?? '—' }}</strong></p>
            </div>
        </div>

        @if ($payment->isTest())
            <div class="my-4 rounded border-2 border-amber-300 bg-amber-50 p-3 text-center text-xs font-semibold text-amber-900" role="alert">
                {{ __('TEST PAYMENT: made through the gateway\'s sandbox. No real money was received; it is left out of every collection total.') }}
            </div>
        @endif

        @if ($payment->status === 'cancelled')
            <div class="my-4 rounded border border-rose-300 bg-rose-50 p-3 text-center text-xs font-semibold text-rose-800">
                {{ __('CANCELLED on :date by :name. Reason: :reason', ['date' => \App\Support\NepaliDate::format($payment->cancelled_at, withTime: true), 'name' => $payment->canceller?->name, 'reason' => $payment->cancel_reason]) }}
            </div>
        @elseif ($payment->approval === 'pending')
            <div class="my-4 rounded border border-amber-300 bg-amber-50 p-3 text-center text-xs font-semibold text-amber-800">
                {{ __('PENDING APPROVAL (:method awaiting verification by a school admin)', ['method' => $payment->method->shortLabel()]) }}
                <span class="block font-normal">{{ __('The split below is a preview: on approval it is worked out again against the dues at that time.') }}</span>
            </div>
        @elseif ($payment->approval === 'rejected')
            <div class="my-4 rounded border border-rose-300 bg-rose-50 p-3 text-center text-xs font-semibold text-rose-800">
                {{ __('REJECTED (:method rejected by a school admin)', ['method' => $payment->method->shortLabel()]) }}
            </div>
        @endif

        <div class="mt-6 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-line font-semibold text-muted">
                    <tr>
                        <th scope="col" class="py-2">{{ __('Description / Invoice') }}</th>
                        <th scope="col" class="py-2 text-right">{{ __('Fee Allocated') }}</th>
                        <th scope="col" class="py-2 text-right">{{ __('Fine') }}</th>
                        <th scope="col" class="py-2 text-right">{{ __('Total') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($atReceipt as $allocation)
                        <tr>
                            <td class="py-2 text-ink">{{ $allocation->invoice?->invoice_no }} ({{ $allocation->invoice?->periodLabel() }})</td>
                            <td class="py-2 text-right text-ink">{{ $money($allocation->amount - $allocation->fine) }}</td>
                            <td class="py-2 text-right text-muted">{{ $allocation->fine > 0 ? $money($allocation->fine) : '—' }}</td>
                            <td class="py-2 text-right font-medium text-ink">{{ $money($allocation->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-line font-bold">
                    @if ($payment->hasExcess())
                        <tr>
                            <td colspan="3" class="py-2 text-right text-violet-800">{{ __('Kept as advance (pays the next invoices):') }}</td>
                            <td class="py-2 text-right text-violet-800">{{ $money($payment->unallocated) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="3" class="py-3 text-right text-ink">{{ __('Total Amount Received:') }}</td>
                        <td class="py-3 text-right text-base text-ink">{{ $money($payment->amount) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="mt-2 text-xs text-ink"><span class="text-muted">{{ __('In words:') }}</span> {{ \App\Services\Fees\Money::inWords($payment->amount) }}</p>

        <div class="mt-4 flex justify-between border-t border-line pt-3 text-xs text-muted">
            <div>
                <p>{{ __('Payment Mode:') }} <strong class="text-ink">{{ $payment->method->label() }}</strong></p>
                @if ($payment->reference)
                    <p>{{ __('Reference:') }} <strong class="text-ink">{{ $payment->reference }}</strong></p>
                @endif
                @if ($payment->tendered)
                    <p>{{ __('Tendered:') }} {{ $money($payment->tendered) }} | {{ __('Change:') }} {{ $money($payment->change()) }}</p>
                @endif
            </div>
            <div class="text-right">
                <p>{{ __('Received By:') }} <strong class="text-ink">{{ $payment->receiver?->name ?? __('Online Payment') }}</strong></p>
                <div class="mt-8 border-t border-muted/50 pt-1 text-center">{{ __('Authorized Signature') }}</div>
            </div>
        </div>
    </div>

    @if ($payment->creditEntries->isNotEmpty() || $advanceBalance > 0)
        <section class="panel mx-auto mt-6 max-w-2xl p-4 text-xs" aria-labelledby="h-receipt-advance">
            <h2 id="h-receipt-advance" class="mb-2 text-sm font-semibold text-ink">{{ __('Advance') }}</h2>
            <p class="text-muted">{!! __(':name holds :amount as advance now.', ['name' => e($payment->student?->fullName()), 'amount' => '<strong class="text-violet-800">'.e($money($advanceBalance)).'</strong>']) !!}</p>
            @if ($payment->creditEntries->isNotEmpty())
                <ul class="mt-2 space-y-1">
                    @foreach ($payment->creditEntries as $entry)
                        <li>
                            {{ \App\Support\NepaliDate::format($entry->entry_on) }}: {{ $entry->type->label() }}
                            @if ($entry->invoice) ({{ $entry->invoice->invoice_no }}, {{ $entry->invoice->periodLabel() }})@endif
                            <strong>{{ $entry->amount > 0 ? '+' : '−' }}{{ $money(abs($entry->amount)) }}</strong>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($laterFromAdvance->isNotEmpty())
                <p class="mt-2 text-muted">{{ __('Applied later from this receipt\'s advance: :invoices.', ['invoices' => $laterFromAdvance->map(fn ($a) => $a->invoice?->invoice_no)->filter()->implode(', ')]) }}</p>
            @endif
        </section>
    @endif

    @can('administer-fees')
        <div class="mx-auto mt-6 max-w-2xl space-y-4">
            @if ($payment->status === 'valid' && $payment->approval === 'pending')
                <div class="panel flex items-center justify-between border-amber-200 bg-amber-50 p-4">
                    <div>
                        <h2 class="text-sm font-semibold text-amber-900">{{ __('Review :method', ['method' => $payment->method->shortLabel()]) }}</h2>
                        <p class="text-xs text-amber-700">{{ match ($payment->method) {
                            \App\Enums\Fees\PaymentMethod::Cheque => __('Approve cheque :reference once it has cleared into the school\'s bank account.', ['reference' => $payment->reference]),
                            \App\Enums\Fees\PaymentMethod::Qr => __('Check transaction :reference in the school\'s merchant account before approving.', ['reference' => $payment->reference]),
                            default => __('Verify voucher reference :reference against school bank account.', ['reference' => $payment->reference]),
                        } }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.fees.receipts.approve', $payment) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">{{ __('Approve') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.fees.receipts.reject', $payment) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm text-rose-700">{{ __('Reject') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($payment->status === 'valid')
                <div class="panel p-4" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="text-xs font-medium text-rose-600 hover:text-rose-800">
                        {{ __('Cancel this receipt...') }}
                    </button>
                    <div x-show="open" x-cloak x-transition:enter.opacity.duration.150ms class="mt-3 border-t border-line pt-3">
                        <form method="POST" action="{{ route('admin.fees.receipts.cancel', $payment) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="reason" class="form-label text-xs">{{ __('Reason for cancellation') }} <span class="text-red-500">*</span></label>
                                <input type="text" id="reason" name="reason" class="form-input text-xs" placeholder="{{ __('e.g. Wrong student selected or duplicate entry') }}" required minlength="5">
                            </div>
                            <p class="text-xs text-muted">{{ __('The invoices this receipt paid (also through its advance) become due again, and what is left of its advance is taken back.') }}</p>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="open = false" class="btn btn-secondary btn-sm">{{ __('Cancel') }}</button>
                                <button type="submit" class="btn btn-danger btn-sm">{{ __('Confirm Cancellation') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    @endcan
@endsection
