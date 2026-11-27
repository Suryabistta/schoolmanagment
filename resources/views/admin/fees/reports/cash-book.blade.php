@extends('layouts.admin')

@section('title', 'Daily Cash Book')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Cash Book']]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Daily Cash Book: {{ \App\Support\NepaliDate::format($date) }}</h1>
            <p class="text-sm text-muted">Daily cash payments summary per counter collector and end-of-day hand-over records.</p>
        </div>
        <form method="GET" action="{{ route('admin.fees.reports.cash-book') }}" class="flex items-center gap-2">
            <label for="date-select" class="text-xs text-muted">Date:</label>
            <input type="date" id="date-select" name="date" value="{{ $date->format('Y-m-d') }}" onchange="this.form.submit()" class="form-input text-xs w-auto">
        </form>
    </div>

    @include('admin.fees._nav')

    {{-- Total Cash Collected Today --}}
    <div class="panel p-5 mb-6 flex items-center justify-between bg-surface">
        <div>
            <span class="block text-xs font-semibold uppercase tracking-wider text-muted">Total Counter Cash on {{ \App\Support\NepaliDate::format($date) }}</span>
            <span class="mt-1 block text-3xl font-extrabold text-ink">{{ \App\Services\Fees\Money::format($totalCash) }}</span>
            <span class="text-xs text-muted">{{ $cashPayments->count() }} cash receipts issued</span>
        </div>
        @if ($qrPayments->isNotEmpty())
            <div class="text-right">
                <span class="block text-xs font-semibold uppercase tracking-wider text-muted">QR / Wallet (not cash)</span>
                <span class="mt-1 block text-xl font-bold text-ink">{{ \App\Services\Fees\Money::format($qrTotal) }}</span>
                <span class="text-xs text-muted">{{ $qrPayments->count() }} receipts, paid into the school's account</span>
            </div>
        @endif
    </div>

    @if ($reopened)
        <div class="panel mb-6 border-rose-300 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <strong class="block">Day reopened: the cash no longer matches what was handed over.</strong>
            @if ($lateEntries->isNotEmpty())
                <span class="block mt-1">{{ $lateEntries->count() }} cash receipt(s) were entered after this day's cash had been handed over: {{ $lateEntries->pluck('receipt_no')->implode(', ') }}.</span>
            @endif
            <span class="block mt-1">Count the difference shown below and confirm a new hand-over; earlier hand-overs stay in the history.</span>
        </div>
    @endif

    {{-- Collectors Summary & Hand-over status --}}
    <section class="panel p-5 sm:p-6 mb-6" aria-labelledby="h-collectors">
        <h2 id="h-collectors" class="font-semibold text-ink mb-4">Collectors & Hand-over Status</h2>

        @if ($byCollector->isEmpty())
            <p class="text-sm text-muted">No cash receipts were recorded on this date.</p>
        @else
            <div class="divide-y divide-line">
                @foreach ($byCollector as $userId => $item)
                    @php
                        $user = $item['user'];
                        $closing = $item['closing'];
                    @endphp
                    <div class="py-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <span class="block font-bold text-ink">{{ $user?->name ?? 'Unknown user' }}</span>
                                <span class="block text-xs text-muted">{{ $user?->email }}</span>
                                <div class="mt-1 flex flex-wrap items-center gap-3 text-xs">
                                    <span>Cash now: <strong class="text-ink">{{ \App\Services\Fees\Money::format($item['total']) }}</strong></span>
                                    <span>Receipts: <strong class="text-ink">{{ $item['count'] }}</strong></span>
                                    @if ($closing)
                                        <span>Handed over: <strong class="text-ink">{{ \App\Services\Fees\Money::format($closing->cash_total) }}</strong> ({{ $closing->receipt_count }} receipts)</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                @if ($closing && ! $item['mismatch'])
                                    <div class="text-right">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                            Handed over to {{ $closing->receiver?->name }}
                                        </span>
                                        <span class="block text-xs text-muted mt-0.5">{{ \App\Support\NepaliDate::format($closing->handed_over_at, withTime: true) }}</span>
                                        @if ($closing->note)
                                            <span class="block text-xs italic text-muted mt-0.5">"{{ $closing->note }}"</span>
                                        @endif
                                    </div>
                                @elseif ($closing)
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                        Mismatch: {{ $item['difference'] >= 0 ? '+' : '−' }}{{ \App\Services\Fees\Money::format(abs($item['difference'])) }} since hand-over
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                        Pending Hand-over
                                    </span>
                                @endif

                                @if (! $closing || $item['mismatch'])
                                    @can('administer-fees')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = true" class="btn btn-primary text-xs">
                                                {{ $closing ? 'Confirm New Hand-over' : 'Confirm Hand-over' }}
                                            </button>

                                            {{-- Confirmation Modal --}}
                                            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4">
                                                <div class="panel max-w-md w-full p-5" @click.outside="open = false">
                                                    <h3 class="font-bold text-ink text-base">Confirm Cash Hand-over</h3>
                                                    <p class="text-xs text-muted mt-1">
                                                        Confirm that <strong>{{ $user?->name }}</strong>'s cash for {{ \App\Support\NepaliDate::format($date) }} now totals
                                                        <strong>{{ \App\Services\Fees\Money::format($item['total']) }}</strong>
                                                        @if ($closing)
                                                            ({{ $item['difference'] >= 0 ? 'collect' : 'return' }} <strong>{{ \App\Services\Fees\Money::format(abs($item['difference'])) }}</strong> against the earlier hand-over of {{ \App\Services\Fees\Money::format($closing->cash_total) }})
                                                        @endif
                                                        and that you have it.
                                                    </p>
                                                    <form method="POST" action="{{ route('admin.fees.reports.hand-over') }}" class="mt-4 space-y-3">
                                                        @csrf
                                                        <input type="hidden" name="user_id" value="{{ $userId }}">
                                                        <input type="hidden" name="closed_on" value="{{ $date->format('Y-m-d') }}">

                                                        <div>
                                                            <label for="note-{{ $userId }}" class="form-label text-xs">Note / Remarks (Optional)</label>
                                                            <input type="text" id="note-{{ $userId }}" name="note" class="form-input text-xs" placeholder="e.g. Deposited in safe">
                                                        </div>

                                                        <div class="flex justify-end gap-2 pt-2 border-t border-line">
                                                            <button type="button" @click="open = false" class="btn btn-secondary text-xs">Cancel</button>
                                                            <button type="submit" class="btn btn-primary text-xs">Confirm Received</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endcan
                                @endif
                            </div>
                        </div>

                        @if ($item['history']->count() > 1 || $item['mismatch'])
                            <details class="mt-2 text-xs text-muted">
                                <summary class="cursor-pointer">Hand-over history ({{ $item['history']->count() }})</summary>
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($item['history'] as $entry)
                                        <li>{{ \App\Support\NepaliDate::format($entry->handed_over_at, withTime: true) }}: {{ \App\Services\Fees\Money::format($entry->cash_total) }} ({{ $entry->receipt_count }} receipts) to {{ $entry->receiver?->name }}@if ($entry->note) — "{{ $entry->note }}"@endif</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Detailed Cash Receipts Table --}}
    @if ($cashPayments->isNotEmpty())
        <section class="panel overflow-hidden" aria-labelledby="h-receipts-list">
            <div class="p-4 border-b border-line bg-surface">
                <h2 id="h-receipts-list" class="font-semibold text-ink text-sm">Cash Receipts on {{ \App\Support\NepaliDate::format($date) }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Receipt No</th>
                            <th scope="col" class="px-4 py-2.5">Student</th>
                            <th scope="col" class="px-4 py-2.5">Admission No</th>
                            <th scope="col" class="px-4 py-2.5">Collector</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Amount</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($cashPayments as $p)
                            <tr>
                                <td class="px-4 py-2 font-mono font-medium text-ink">
                                    {{ $p->receipt_no }}
                                    @if ($lateEntries->contains('id', $p->id))
                                        <span class="ml-1 inline-flex rounded-full bg-rose-50 px-2 py-0.5 font-sans text-xs font-medium text-rose-800" title="Entered {{ \App\Support\NepaliDate::format($p->created_at, withTime: true) }}">Entered after hand-over</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 font-medium text-ink">{{ $p->student?->fullName() }}</td>
                                <td class="px-4 py-2 font-mono text-xs text-muted">{{ $p->student?->admission_no }}</td>
                                <td class="px-4 py-2 text-xs text-muted">{{ $p->receiver?->name }}</td>
                                <td class="px-4 py-2 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($p->amount) }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('admin.fees.receipts.show', $p) }}" class="text-link hover:underline text-xs" target="_blank">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($qrPayments->isNotEmpty())
        <section class="panel mt-6 overflow-hidden" aria-labelledby="h-qr-list">
            <div class="p-4 border-b border-line bg-surface">
                <h2 id="h-qr-list" class="font-semibold text-ink text-sm">QR / Wallet Receipts on {{ \App\Support\NepaliDate::format($date) }}</h2>
                <p class="text-xs text-muted">Not cash: paid straight into the school's account, so not part of any hand-over. Match the transaction IDs against the merchant statement.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Receipt No</th>
                            <th scope="col" class="px-4 py-2.5">Student</th>
                            <th scope="col" class="px-4 py-2.5">Transaction ID</th>
                            <th scope="col" class="px-4 py-2.5">Collector</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($qrPayments as $p)
                            <tr>
                                <td class="px-4 py-2 font-mono font-medium"><a href="{{ route('admin.fees.receipts.show', $p) }}" class="text-link hover:underline">{{ $p->receipt_no }}</a></td>
                                <td class="px-4 py-2 font-medium text-ink">{{ $p->student?->fullName() }}</td>
                                <td class="px-4 py-2 font-mono text-xs text-muted">{{ $p->reference }}</td>
                                <td class="px-4 py-2 text-xs text-muted">{{ $p->receiver?->name }}</td>
                                <td class="px-4 py-2 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($p->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($cashRefunds->isNotEmpty())
        <section class="panel mt-6 overflow-hidden" aria-labelledby="h-refunds">
            <div class="p-4 border-b border-line bg-surface">
                <h2 id="h-refunds" class="font-semibold text-ink text-sm">Advance refunded in cash on {{ \App\Support\NepaliDate::format($date) }}: {{ \App\Services\Fees\Money::format((int) -$cashRefunds->sum('amount')) }}</h2>
                <p class="text-xs text-muted">Paid out by a school admin; not taken from the collectors' cash above.</p>
            </div>
            <ul class="divide-y divide-line text-sm">
                @foreach ($cashRefunds as $refund)
                    <li class="flex flex-wrap justify-between gap-2 px-4 py-2">
                        <span>{{ $refund->student?->fullName() }} <span class="text-xs text-muted">· {{ $refund->note }} · by {{ $refund->creator?->name }}</span></span>
                        <strong>{{ \App\Services\Fees\Money::format(abs($refund->amount)) }}</strong>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
