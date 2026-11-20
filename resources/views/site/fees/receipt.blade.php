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
                <a href="{{ route('fees.pay.dues') }}" class="btn btn-secondary text-xs">← Back to dues</a>
                <button type="button" onclick="window.print()" class="btn btn-primary text-xs">
                    <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                    <span>Print Receipt</span>
                </button>
            </div>

            {{-- Printable Card --}}
            <div class="rounded-(--radius-card) border border-line bg-white p-6 sm:p-8 shadow-(--shadow-card) print:border-none print:shadow-none print:p-0">
                <div class="border-b-2 border-line pb-4 text-center">
                    <h1 class="text-xl font-bold text-ink">{{ current_school()->name }}</h1>
                    @if (setting('school_address'))
                        <p class="text-xs text-muted">{{ setting('school_address') }}</p>
                    @endif
                    <div class="mt-2 inline-block rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-emerald-800">
                        OFFICIAL ONLINE PAYMENT RECEIPT
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <p><span class="text-muted">Receipt No:</span> <strong class="font-mono text-ink">{{ $payment?->receipt_no }}</strong></p>
                        <p><span class="text-muted">Payment Date:</span> <strong class="text-ink">{{ $payment?->paid_on?->format('Y-m-d') }}</strong></p>
                        <p><span class="text-muted">Transaction ID:</span> <strong class="font-mono text-ink truncate">{{ $online->transaction_uuid }}</strong></p>
                    </div>
                    <div class="text-right">
                        <p><span class="text-muted">Student:</span> <strong class="text-ink">{{ $student?->fullName() }}</strong></p>
                        <p><span class="text-muted">Admission No:</span> <strong class="font-mono text-ink">{{ $student?->admission_no }}</strong></p>
                        <p><span class="text-muted">Class:</span> <strong class="text-ink">{{ $student?->currentEnrollment?->section?->label() ?? '—' }}</strong></p>
                    </div>
                </div>

                <div class="mt-6">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-line font-semibold text-muted">
                            <tr>
                                <th class="py-2">Description / Invoiced Period</th>
                                <th class="py-2 text-right">Fee Allocated</th>
                                <th class="py-2 text-right">Fine</th>
                                <th class="py-2 text-right">Total (Rs)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @if ($payment && $payment->allocations->isNotEmpty())
                                @foreach ($payment->allocations as $alloc)
                                    <tr>
                                        <td class="py-2 text-ink">
                                            Invoice #{{ $alloc->invoice?->invoice_no }} ({{ \App\Services\Fees\BsCalendar::monthName($alloc->invoice?->bs_month ?? 1) }} {{ $alloc->invoice?->bs_year }})
                                        </td>
                                        <td class="py-2 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($alloc->amount - $alloc->fine) }}</td>
                                        <td class="py-2 text-right text-muted">{{ $alloc->fine > 0 ? 'Rs ' . \App\Services\Fees\Money::format($alloc->fine) : '—' }}</td>
                                        <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($alloc->amount) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="py-2 text-ink">School Fee Online Payment</td>
                                    <td class="py-2 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($online->amount) }}</td>
                                    <td class="py-2 text-right text-muted">—</td>
                                    <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($online->amount) }}</td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot class="border-t-2 border-line font-bold">
                            <tr>
                                <td colspan="3" class="py-3 text-right text-ink">Total Amount Paid:</td>
                                <td class="py-3 text-right text-base text-ink">Rs {{ \App\Services\Fees\Money::format($online->amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-6 border-t border-line pt-3 flex justify-between text-xs text-muted">
                    <div>
                        <p>Payment Mode: <strong class="text-ink uppercase">{{ $online->gateway }}</strong></p>
                        @if ($online->gateway_txn)
                            <p>Gateway Ref: <strong class="text-ink">{{ $online->gateway_txn }}</strong></p>
                        @endif
                        <p>Status: <strong class="text-emerald-700 uppercase">Confirmed & Settled</strong></p>
                    </div>
                    <div class="text-right">
                        <p>System Generated Electronic Receipt</p>
                        <p class="mt-4 font-mono text-[10px] text-muted">Verified: {{ $online->verified_at?->format('Y-m-d H:i:s') }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-6 text-center print:hidden">
                <a href="{{ route('home') }}" class="btn btn-secondary text-xs">Return to School Website</a>
            </div>
        </div>
    </div>
@endsection
