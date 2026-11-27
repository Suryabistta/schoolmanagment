@extends('layouts.site')

@section('title', 'Payment Receipt ' . ($payment ? $payment->receipt_no : ''))

@section('content')
    <div class="bg-surface py-10 sm:py-16">
        <div class="container-site max-w-2xl">
            @if (session('success'))
                <div class="mb-6 rounded-(--radius-control) border border-emerald-200 bg-emerald-50 p-4 text-center text-sm font-semibold text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mb-4 flex items-center justify-between print:hidden">
                <a href="{{ route('fees.pay.dues') }}" class="btn btn-secondary text-xs">{{ __('← Back to dues') }}</a>
                <button type="button" onclick="window.print()" class="btn btn-primary text-xs">
                    <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                    <span>{{ __('Print Receipt') }}</span>
                </button>
            </div>

            @if ($payment->isTest())
                <div role="alert" class="mb-6 rounded-(--radius-control) border-2 border-amber-300 bg-amber-50 p-4 text-center text-sm text-amber-900">
                    <strong class="block font-extrabold uppercase tracking-wider">{{ __('TEST PAYMENT') }}</strong>
                    {{ __('Made in the gateway\'s test mode: no real money was received and this is not a valid fee receipt.') }}
                </div>
            @endif

            {{-- Printable Card --}}
            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card) print:border-none print:shadow-none print:p-0">
                <div class="border-b-2 border-line pb-4 text-center">
                    <h1 class="text-xl font-bold text-ink">{{ setting('school_name') ?: current_school()->name }}</h1>
                    @if (setting('address'))
                        <p class="text-xs text-muted">{{ setting('address') }}</p>
                    @endif
                    <div class="mt-2 inline-block rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-emerald-800">
                        {{ __('OFFICIAL ONLINE PAYMENT RECEIPT') }}
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <p><span class="text-muted">{{ __('Receipt No:') }}</span> <strong class="font-mono text-ink">{{ $payment?->receipt_no }}</strong></p>
                        <p><span class="text-muted">{{ __('Payment Date:') }}</span> <strong class="text-ink">{{ $payment?->paid_on ? \App\Support\NepaliDate::format($payment->paid_on) : '' }}</strong></p>
                        <p><span class="text-muted">{{ __('Transaction ID:') }}</span> <strong class="font-mono text-ink truncate">{{ $online->transaction_uuid }}</strong></p>
                    </div>
                    <div class="text-right">
                        <p><span class="text-muted">{{ __('Student:') }}</span> <strong class="text-ink">{{ $student?->fullName() }}</strong></p>
                        <p><span class="text-muted">{{ __('Admission No:') }}</span> <strong class="font-mono text-ink">{{ $student?->admission_no }}</strong></p>
                        <p><span class="text-muted">{{ __('Class:') }}</span> <strong class="text-ink">{{ $student?->currentEnrollment?->section?->label() ?? '—' }}</strong></p>
                    </div>
                </div>

                <div class="mt-6">
                    <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-line font-semibold text-muted">
                            <tr>
                                <th class="py-2">{{ __('Description / Invoiced Period') }}</th>
                                <th class="py-2 text-right">{{ __('Fee Allocated') }}</th>
                                <th class="py-2 text-right">{{ __('Fine') }}</th>
                                <th class="py-2 text-right">{{ __('Total (Rs)') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @php $allocations = $payment->allocations->where('from_advance', false); @endphp
                            @if ($allocations->isNotEmpty())
                                @foreach ($allocations as $alloc)
                                    <tr>
                                        <td class="py-2 text-ink">
                                            {{ __('Invoice') }} #{{ $alloc->invoice?->invoice_no }} ({{ $alloc->invoice?->periodLabel() }})
                                        </td>
                                        <td class="py-2 text-right text-ink">{{ \App\Services\Fees\Money::format($alloc->amount - $alloc->fine) }}</td>
                                        <td class="py-2 text-right text-muted">{{ $alloc->fine > 0 ? \App\Services\Fees\Money::format($alloc->fine) : '—' }}</td>
                                        <td class="py-2 text-right font-medium text-ink">{{ \App\Services\Fees\Money::format($alloc->amount) }}</td>
                                    </tr>
                                @endforeach
                            @elseif (! $payment->hasExcess())
                                <tr>
                                    <td class="py-2 text-ink">{{ __('School Fee Online Payment') }}</td>
                                    <td class="py-2 text-right text-ink">{{ \App\Services\Fees\Money::format($online->amount) }}</td>
                                    <td class="py-2 text-right text-muted">—</td>
                                    <td class="py-2 text-right font-medium text-ink">{{ \App\Services\Fees\Money::format($online->amount) }}</td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot class="border-t-2 border-line font-bold">
                            @if ($payment->hasExcess())
                                <tr class="font-normal">
                                    <td colspan="3" class="py-2 text-right text-violet-800">{{ __('Kept as advance (it pays your next fees):') }}</td>
                                    <td class="py-2 text-right text-violet-800">{{ \App\Services\Fees\Money::format($payment->unallocated) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="3" class="py-3 text-right text-ink">{{ __('Total Amount Paid:') }}</td>
                                <td class="py-3 text-right text-base text-ink">{{ \App\Services\Fees\Money::format($online->amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                    <p class="mt-2 text-xs text-ink"><span class="text-muted">{{ __('Amount in words:') }}</span> {{ \App\Services\Fees\Money::inWords($online->amount) }}</p>
                </div>

                <div class="mt-6 border-t border-line pt-3 flex justify-between text-xs text-muted">
                    <div>
                        <p>{{ __('Payment Mode:') }} <strong class="text-ink">{{ \App\Enums\Fees\PaymentMethod::tryFrom($online->gateway)?->label() ?? $online->gateway }}</strong></p>
                        @if ($online->gateway_txn)
                            <p>{{ __('Gateway Ref:') }} <strong class="text-ink">{{ $online->gateway_txn }}</strong></p>
                        @endif
                        @if ($payment->isTest())
                            <p>{{ __('Status:') }} <strong class="text-amber-800 uppercase">{{ __('TEST – not a real payment') }}</strong></p>
                        @else
                            <p>{{ __('Status:') }} <strong class="text-emerald-700 uppercase">{{ __('Confirmed & Settled') }}</strong></p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p>{{ __('System Generated Electronic Receipt') }}</p>
                        <p class="mt-4 font-mono text-[10px] text-muted">{{ __('Verified:') }} {{ $online->verified_at ? \App\Support\NepaliDate::format($online->verified_at, withTime: true) : '' }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-6 text-center print:hidden">
                <a href="{{ route('home') }}" class="btn btn-secondary text-xs">{{ __('Return to School Website') }}</a>
            </div>
        </div>
    </div>
@endsection
