@extends('layouts.admin')

@section('title', __('Daily Cash Book'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Cash Book')]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Daily Cash Book: :date', ['date' => \App\Support\NepaliDate::format($date)]) }}</h1>
            <p class="text-sm text-muted">{{ __('Daily cash payments summary per counter collector and end-of-day hand-over records.') }}</p>
        </div>
        <form method="GET" action="{{ route('admin.fees.reports.cash-book') }}">
            <x-admin.date-field name="date" id="date-select" :label="__('Date:')" :value="$date" layout="inline" :submit="true" required />
        </form>
    </div>

    @include('admin.fees._nav')

    {{-- Total Cash Collected Today --}}
    <div class="panel p-5 mb-6 flex items-center justify-between bg-surface">
        <div>
            <span class="block text-xs font-semibold uppercase tracking-wider text-muted">{{ __('Total Counter Cash on :date', ['date' => \App\Support\NepaliDate::format($date)]) }}</span>
            <span class="mt-1 block text-3xl font-extrabold text-ink">{{ \App\Services\Fees\Money::format($totalCash) }}</span>
            <span class="text-xs text-muted">{{ trans_choice(':count cash receipt issued|:count cash receipts issued', $cashPayments->count()) }}</span>
        </div>
        @if ($qrPayments->isNotEmpty())
            <div class="text-right">
                <span class="block text-xs font-semibold uppercase tracking-wider text-muted">{{ __('QR / Wallet (not cash)') }}</span>
                <span class="mt-1 block text-xl font-bold text-ink">{{ \App\Services\Fees\Money::format($qrTotal) }}</span>
                <span class="text-xs text-muted">{{ trans_choice(":count receipt, paid into the school's account|:count receipts, paid into the school's account", $qrPayments->count()) }}</span>
            </div>
        @endif
    </div>

    @if ($reopened)
        <div class="panel mb-6 border-rose-300 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <strong class="block">{{ __('Day reopened: the cash no longer matches what was handed over.') }}</strong>
            @if ($lateEntries->isNotEmpty())
                <span class="block mt-1">{!! __(':count cash receipt(s) were entered after this day\'s cash had been handed over: :receipts.', ['count' => e($lateEntries->count()), 'receipts' => e($lateEntries->pluck('receipt_no')->implode(', '))]) !!}</span>
            @endif
            <span class="block mt-1">{{ __('Count the difference shown below and confirm a new hand-over; earlier hand-overs stay in the history.') }}</span>
        </div>
    @endif

    {{-- Collectors Summary & Hand-over status --}}
    <section class="panel p-5 sm:p-6 mb-6" aria-labelledby="h-collectors">
        <h2 id="h-collectors" class="font-semibold text-ink mb-4">{{ __('Collectors & Hand-over Status') }}</h2>

        @if ($byCollector->isEmpty())
            <p class="text-sm text-muted">{{ __('No cash receipts were recorded on this date.') }}</p>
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
                                <span class="block font-bold text-ink">{{ $user?->name ?? __('Unknown user') }}</span>
                                <span class="block text-xs text-muted">{{ $user?->email }}</span>
                                <div class="mt-1 flex flex-wrap items-center gap-3 text-xs">
                                    <span>{{ __('Cash now:') }} <strong class="text-ink">{{ \App\Services\Fees\Money::format($item['total']) }}</strong></span>
                                    <span>{{ __('Receipts:') }} <strong class="text-ink">{{ $item['count'] }}</strong></span>
                                    @if ($closing)
                                        <span>{{ __('Handed over:') }} <strong class="text-ink">{{ \App\Services\Fees\Money::format($closing->cash_total) }}</strong> ({{ trans_choice(':count receipt|:count receipts', $closing->receipt_count) }})</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                @if ($closing && ! $item['mismatch'])
                                    <div class="text-right">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                            {{ __('Handed over to :name', ['name' => $closing->receiver?->name]) }}
                                        </span>
                                        <span class="block text-xs text-muted mt-0.5">{{ \App\Support\NepaliDate::format($closing->handed_over_at, withTime: true) }}</span>
                                        @if ($closing->note)
                                            <span class="block text-xs italic text-muted mt-0.5">"{{ $closing->note }}"</span>
                                        @endif
                                    </div>
                                @elseif ($closing)
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                        {{ __('Mismatch: :amount since hand-over', ['amount' => ($item['difference'] >= 0 ? '+' : '−').\App\Services\Fees\Money::format(abs($item['difference']))]) }}
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                        {{ __('Pending Hand-over') }}
                                    </span>
                                @endif

                                @if (! $closing || $item['mismatch'])
                                    @can('administer-fees')
                                        <div x-data="{ open: false }" x-id="['handover-title']" @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }"
                                             x-effect="if (open) $nextTick(() => $refs.note?.focus())">
                                            <button type="button" x-ref="trigger" @click="open = true" aria-haspopup="dialog" class="btn btn-primary btn-sm">
                                                {{ $closing ? __('Confirm New Hand-over') : __('Confirm Hand-over') }}
                                            </button>

                                            {{-- Confirmation Modal --}}
                                            <div x-show="open" x-cloak x-transition.opacity.duration.200ms class="dialog-backdrop">
                                                <div x-show="open" x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                                                     role="dialog" aria-modal="true" :aria-labelledby="$id('handover-title')" class="dialog-panel max-w-md p-5" @click.outside="open = false">
                                                    <h3 :id="$id('handover-title')" class="font-bold text-ink text-base">{{ __('Confirm Cash Hand-over') }}</h3>
                                                    <p class="text-xs text-muted mt-1">
                                                        @php
                                                            $handOverValues = [
                                                                'name' => e($user?->name),
                                                                'date' => e(\App\Support\NepaliDate::format($date)),
                                                                'total' => e(\App\Services\Fees\Money::format($item['total'])),
                                                                'difference' => e(\App\Services\Fees\Money::format(abs($item['difference']))),
                                                                'earlier' => $closing ? e(\App\Services\Fees\Money::format($closing->cash_total)) : '',
                                                            ];
                                                        @endphp
                                                        @if (! $closing)
                                                            {!! __('Confirm that <strong>:name</strong>\'s cash for :date now totals <strong>:total</strong> and that you have it.', $handOverValues) !!}
                                                        @elseif ($item['difference'] >= 0)
                                                            {!! __('Confirm that <strong>:name</strong>\'s cash for :date now totals <strong>:total</strong> (collect <strong>:difference</strong> against the earlier hand-over of :earlier) and that you have it.', $handOverValues) !!}
                                                        @else
                                                            {!! __('Confirm that <strong>:name</strong>\'s cash for :date now totals <strong>:total</strong> (return <strong>:difference</strong> against the earlier hand-over of :earlier) and that you have it.', $handOverValues) !!}
                                                        @endif
                                                    </p>
                                                    <form method="POST" action="{{ route('admin.fees.reports.hand-over') }}" class="mt-4 space-y-3">
                                                        @csrf
                                                        <input type="hidden" name="user_id" value="{{ $userId }}">
                                                        <input type="hidden" name="closed_on" value="{{ $date->format('Y-m-d') }}">

                                                        <div>
                                                            <label for="note-{{ $userId }}" class="form-label text-xs">{{ __('Note / Remarks (Optional)') }}</label>
                                                            <input type="text" id="note-{{ $userId }}" x-ref="note" name="note" class="form-input text-xs" placeholder="{{ __('e.g. Deposited in safe') }}">
                                                        </div>

                                                        <div class="flex justify-end gap-2 pt-2 border-t border-line">
                                                            <button type="button" @click="open = false; $refs.trigger.focus()" class="btn btn-secondary btn-sm">{{ __('Cancel') }}</button>
                                                            <button type="submit" class="btn btn-primary btn-sm">{{ __('Confirm Received') }}</button>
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
                                <summary class="cursor-pointer">{{ __('Hand-over history (:count)', ['count' => $item['history']->count()]) }}</summary>
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($item['history'] as $entry)
                                        <li>{{ __(':date: :amount (:receipts) to :name', ['date' => \App\Support\NepaliDate::format($entry->handed_over_at, withTime: true), 'amount' => \App\Services\Fees\Money::format($entry->cash_total), 'receipts' => trans_choice(':count receipt|:count receipts', $entry->receipt_count), 'name' => $entry->receiver?->name]) }}@if ($entry->note) — "{{ $entry->note }}"@endif</li>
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
                <h2 id="h-receipts-list" class="font-semibold text-ink text-sm">{{ __('Cash Receipts on :date', ['date' => \App\Support\NepaliDate::format($date)]) }}</h2>
            </div>
            <div class="overflow-x-auto table-stack relative">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('Receipt No') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Student') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Admission No') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Collector') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('Amount') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($cashPayments as $p)
                            <tr>
                                <td class="px-4 py-2 font-mono font-medium text-ink">
                                    {{ $p->receipt_no }}
                                    @if ($lateEntries->contains('id', $p->id))
                                        <span class="badge ml-1 bg-rose-50 font-sans text-rose-800" title="{{ __('Entered :date', ['date' => \App\Support\NepaliDate::format($p->created_at, withTime: true)]) }}">{{ __('Entered after hand-over') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 font-medium text-ink">{{ $p->student?->fullName() }}</td>
                                <td class="px-4 py-2 font-mono text-xs text-muted">{{ $p->student?->admission_no }}</td>
                                <td class="px-4 py-2 text-xs text-muted">{{ $p->receiver?->name }}</td>
                                <td class="px-4 py-2 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($p->amount) }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('admin.fees.receipts.show', $p) }}" class="text-link hover:underline text-xs" target="_blank">{{ __('View') }}</a>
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
                <h2 id="h-qr-list" class="font-semibold text-ink text-sm">{{ __('QR / Wallet Receipts on :date', ['date' => \App\Support\NepaliDate::format($date)]) }}</h2>
                <p class="text-xs text-muted">{{ __('Not cash: paid straight into the school\'s account, so not part of any hand-over. Match the transaction IDs against the merchant statement.') }}</p>
            </div>
            <div class="overflow-x-auto table-stack relative">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('Receipt No') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Student') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Transaction ID') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ __('Collector') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('Amount') }}</th>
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
                <h2 id="h-refunds" class="font-semibold text-ink text-sm">{{ __('Advance refunded in cash on :date: :amount', ['date' => \App\Support\NepaliDate::format($date), 'amount' => \App\Services\Fees\Money::format((int) -$cashRefunds->sum('amount'))]) }}</h2>
                <p class="text-xs text-muted">{{ __('Paid out by a school admin; not taken from the collectors\' cash above.') }}</p>
            </div>
            <ul class="divide-y divide-line text-sm">
                @foreach ($cashRefunds as $refund)
                    <li class="flex flex-wrap justify-between gap-2 px-4 py-2">
                        <span>{{ $refund->student?->fullName() }} <span class="text-xs text-muted">· {{ $refund->note }} · {{ __('by :name', ['name' => $refund->creator?->name]) }}</span></span>
                        <strong>{{ \App\Services\Fees\Money::format(abs($refund->amount)) }}</strong>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
