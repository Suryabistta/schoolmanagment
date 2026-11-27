@extends('layouts.admin')

@section('title', 'Receipt ' . $payment->receipt_no)
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Receipts', 'url' => route('admin.fees.receipts.index')], ['label' => $payment->receipt_no]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-xl font-bold text-ink">Receipt #{{ $payment->receipt_no }}</h1>
            <p class="text-sm text-muted">Issued on {{ $payment->paid_on->format('Y-m-d') }} · Fiscal Year {{ $payment->fiscal_year }}</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                <span>Print Receipt</span>
            </button>
            <a href="{{ route('admin.fees.receipts.index') }}" class="btn btn-secondary">All receipts</a>
        </div>
    </div>

    {{-- Printable Receipt Container --}}
    <div class="mx-auto max-w-2xl bg-white p-6 sm:p-8 rounded-(--radius-control) border border-line shadow-sm print:border-none print:shadow-none print:p-0">
        {{-- School Header --}}
        <div class="border-b-2 border-line pb-4 text-center">
            <h2 class="text-xl font-bold text-ink">{{ current_school()->name }}</h2>
            @if (setting('school_address'))
                <p class="text-xs text-muted">{{ setting('school_address') }}</p>
            @endif
            @if (setting('school_phone'))
                <p class="text-xs text-muted">Tel: {{ setting('school_phone') }}</p>
            @endif
            <div class="mt-2 inline-block rounded-full bg-surface px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-ink">
                FEE RECEIPT
            </div>
        </div>

        {{-- Meta details --}}
        <div class="mt-4 grid grid-cols-2 gap-4 text-xs">
            <div>
                <p><span class="text-muted">Receipt No:</span> <strong class="font-mono text-ink">{{ $payment->receipt_no }}</strong></p>
                <p><span class="text-muted">Date (AD):</span> <strong class="text-ink">{{ $payment->paid_on->format('Y-m-d') }}</strong></p>
                @if ($payment->bsDate())
                    <p><span class="text-muted">Date (BS):</span> <strong class="text-ink">{{ $payment->bsDate() }}</strong></p>
                @endif
            </div>
            <div class="text-right">
                <p><span class="text-muted">Student:</span> <strong class="text-ink">{{ $payment->student?->fullName() }}</strong></p>
                <p><span class="text-muted">Admission No:</span> <strong class="font-mono text-ink">{{ $payment->student?->admission_no }}</strong></p>
                <p><span class="text-muted">Class:</span> <strong class="text-ink">{{ $payment->student?->currentEnrollment?->section?->label() ?? '—' }}</strong></p>
            </div>
        </div>

        @if ($payment->isTest())
            <div class="my-4 rounded border-2 border-amber-300 bg-amber-50 p-3 text-center text-xs font-semibold text-amber-900" role="alert">
                TEST PAYMENT: made through the gateway's sandbox. No real money was received; it is left out of every collection total.
            </div>
        @endif

        {{-- Status Notice if not valid --}}
        @if ($payment->status === 'cancelled')
            <div class="my-4 rounded border border-rose-300 bg-rose-50 p-3 text-center text-xs font-semibold text-rose-800">
                CANCELLED on {{ $payment->cancelled_at?->format('Y-m-d H:i') }} by {{ $payment->canceller?->name }}. Reason: {{ $payment->cancel_reason }}
            </div>
        @elseif ($payment->approval === 'pending')
            <div class="my-4 rounded border border-amber-300 bg-amber-50 p-3 text-center text-xs font-semibold text-amber-800">
                PENDING APPROVAL (Bank deposit awaiting verification by school admin)
                <span class="block font-normal">The split below is a preview: on approval it is worked out again against the dues at that time.</span>
            </div>
        @elseif ($payment->approval === 'rejected')
            <div class="my-4 rounded border border-rose-300 bg-rose-50 p-3 text-center text-xs font-semibold text-rose-800">
                REJECTED (Bank deposit rejected by admin)
            </div>
        @endif

        {{-- Allocations Table --}}
        <div class="mt-6">
            <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-line font-semibold text-muted">
                    <tr>
                        <th class="py-2">Description / Invoice</th>
                        <th class="py-2 text-right">Fee Allocated</th>
                        <th class="py-2 text-right">Fine</th>
                        <th class="py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($payment->allocations as $allocation)
                        <tr>
                            <td class="py-2 text-ink">
                                {{ $allocation->invoice?->invoice_no }} ({{ \App\Services\Fees\BsCalendar::monthName($allocation->invoice?->bs_month ?? 1) }} {{ $allocation->invoice?->bs_year }})
                            </td>
                            <td class="py-2 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($allocation->amount - $allocation->fine) }}</td>
                            <td class="py-2 text-right text-muted">
                                {{ $allocation->fine > 0 ? 'Rs ' . \App\Services\Fees\Money::format($allocation->fine) : '—' }}
                            </td>
                            <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($allocation->amount) }}</td>
                        </tr>
                    @empty
                        @unless ($payment->hasExcess())
                            <tr>
                                <td class="py-2 text-ink">General Fee Payment</td>
                                <td class="py-2 text-right text-ink">Rs {{ \App\Services\Fees\Money::format($payment->amount) }}</td>
                                <td class="py-2 text-right text-muted">—</td>
                                <td class="py-2 text-right font-medium text-ink">Rs {{ \App\Services\Fees\Money::format($payment->amount) }}</td>
                            </tr>
                        @endunless
                    @endforelse
                </tbody>
                <tfoot class="border-t-2 border-line font-bold">
                    @if ($payment->hasExcess())
                        <tr>
                            <td colspan="3" class="py-2 text-right text-violet-800">Excess, not applied to any invoice (refund or hold as advance):</td>
                            <td class="py-2 text-right text-violet-800">{{ \App\Services\Fees\Money::format($payment->unallocated) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="3" class="py-3 text-right text-ink">Total Amount Received:</td>
                        <td class="py-3 text-right text-base text-ink">Rs {{ \App\Services\Fees\Money::format($payment->amount) }}</td>
                    </tr>
                </tfoot>
            </table>
            </div>
        </div>

        {{-- Payment Method details --}}
        <div class="mt-4 border-t border-line pt-3 text-xs text-muted flex justify-between">
            <div>
                <p>Payment Mode: <strong class="text-ink uppercase">{{ $payment->method }}</strong></p>
                @if ($payment->reference)
                    <p>Reference: <strong class="text-ink">{{ $payment->reference }}</strong></p>
                @endif
                @if ($payment->tendered)
                    <p>Tendered: Rs {{ \App\Services\Fees\Money::format($payment->tendered) }} | Change: Rs {{ \App\Services\Fees\Money::format($payment->change()) }}</p>
                @endif
            </div>
            <div class="text-right">
                <p>Received By: <strong class="text-ink">{{ $payment->receiver?->name ?? 'Online Payment' }}</strong></p>
                <div class="mt-8 border-t border-muted/50 pt-1 text-center">Authorized Signature</div>
            </div>
        </div>
    </div>

    {{-- Admin Actions (Cancel / Approve / Reject) --}}
    @can('administer-fees')
        <div class="mx-auto mt-6 max-w-2xl print:hidden space-y-4">
            @if ($payment->status === 'valid' && $payment->approval === 'pending')
                <div class="panel p-4 flex items-center justify-between bg-amber-50 border-amber-200">
                    <div>
                        <h2 class="font-semibold text-amber-900 text-sm">Review Bank Deposit</h2>
                        <p class="text-xs text-amber-700">Verify voucher reference {{ $payment->reference }} against school bank account.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.fees.receipts.approve', $payment) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary text-xs">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.fees.receipts.reject', $payment) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary text-xs text-rose-700">Reject</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($payment->status === 'valid')
                <div class="panel p-4" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="text-xs font-medium text-rose-600 hover:text-rose-800">
                        Cancel this receipt...
                    </button>
                    <div x-show="open" x-cloak class="mt-3 border-t border-line pt-3">
                        <form method="POST" action="{{ route('admin.fees.receipts.cancel', $payment) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="reason" class="form-label text-xs">Reason for cancellation <span class="text-red-500">*</span></label>
                                <input type="text" id="reason" name="reason" class="form-input text-xs" placeholder="e.g. Wrong student selected or duplicate entry" required minlength="5">
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="open = false" class="btn btn-secondary text-xs">Cancel</button>
                                <button type="submit" class="btn btn-danger text-xs">Confirm Cancellation</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    @endcan

    @if (!empty($autoPrint))
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() { window.print(); }, 300);
            });
        </script>
    @endif
@endsection
