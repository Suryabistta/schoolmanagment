@extends('layouts.admin')

@section('title', __('Daily Cash Book'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Cash Book')]]" />
@endsection

@php
    $money = fn (int $paisa) => \App\Services\Fees\Money::format($paisa);
    $day = \App\Support\NepaliDate::format($date);
@endphp

@section('content')
    <x-admin.page-header :title="__('Daily Cash Book')" :description="__('Daily cash payments summary per counter collector and end-of-day hand-over records.')" />

    <form method="GET" action="{{ route('admin.fees.reports.cash-book') }}" class="toolbar items-start">
        <x-admin.date-field name="date" id="date-select" :label="__('Date')" :value="$date" layout="inline" :submit="true" required />
        <button type="submit" class="btn btn-secondary">{{ __('Go') }}</button>
    </form>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Counter cash') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $money($totalCash) }}</p>
            <p class="kpi-note">{{ trans_choice(':count cash receipt issued|:count cash receipts issued', $cashPayments->count()) }}</p>
        </div>
        @if ($qrPayments->isNotEmpty())
            <div class="card kpi">
                <p class="kpi-label">{{ __('QR / Wallet (not cash)') }}</p>
                <p class="kpi-value whitespace-nowrap">{{ $money($qrTotal) }}</p>
                <p class="kpi-note">{{ trans_choice(":count receipt, paid into the school's account|:count receipts, paid into the school's account", $qrPayments->count()) }}</p>
            </div>
        @endif
    </div>

    @if ($reopened)
        <div class="mb-6 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <strong class="block font-semibold">{{ __('Day reopened: the cash no longer matches what was handed over.') }}</strong>
            @if ($lateEntries->isNotEmpty())
                <span class="mt-1 block">{!! __(':count cash receipt(s) were entered after this day\'s cash had been handed over: :receipts.', ['count' => e($lateEntries->count()), 'receipts' => e($lateEntries->pluck('receipt_no')->implode(', '))]) !!}</span>
            @endif
            <span class="mt-1 block">{{ __('Count the difference shown below and confirm a new hand-over; earlier hand-overs stay in the history.') }}</span>
        </div>
    @endif

    <section class="card mb-6" aria-labelledby="h-collectors">
        <div class="card-header"><h2 id="h-collectors" class="card-title">{{ __('Collectors & Hand-over Status') }}</h2></div>

        @if ($byCollector->isEmpty())
            <p class="p-5 text-sm text-muted">{{ __('No cash receipts were recorded on this date.') }}</p>
        @else
            <div class="divide-y divide-line-soft">
                @foreach ($byCollector as $userId => $item)
                    @php
                        $user = $item['user'];
                        $closing = $item['closing'];
                    @endphp
                    <div class="px-5 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $user?->name ?? __('Unknown user') }}</p>
                                <p class="text-xs text-muted">{{ $user?->email }}</p>
                                <p class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted">
                                    <span>{{ __('Cash now:') }} <strong class="font-semibold tabular-nums text-ink">{{ $money($item['total']) }}</strong></span>
                                    <span>{{ __('Receipts:') }} <strong class="font-semibold tabular-nums text-ink">{{ $item['count'] }}</strong></span>
                                    @if ($closing)
                                        <span>{{ __('Handed over:') }} <strong class="font-semibold tabular-nums text-ink">{{ $money($closing->cash_total) }}</strong> ({{ trans_choice(':count receipt|:count receipts', $closing->receipt_count) }})</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                @if ($closing && ! $item['mismatch'])
                                    <div class="text-right">
                                        <span class="badge badge-success">{{ __('Handed over to :name', ['name' => $closing->receiver?->name]) }}</span>
                                        <span class="mt-1 block text-xs text-muted">{{ \App\Support\NepaliDate::format($closing->handed_over_at, withTime: true) }}</span>
                                        @if ($closing->note)
                                            <span class="mt-0.5 block text-xs text-muted">“{{ $closing->note }}”</span>
                                        @endif
                                    </div>
                                @elseif ($closing)
                                    <span class="badge badge-danger">{{ __('Mismatch: :amount since hand-over', ['amount' => ($item['difference'] >= 0 ? '+' : '−').$money(abs($item['difference']))]) }}</span>
                                @else
                                    <span class="badge badge-warning">{{ __('Pending Hand-over') }}</span>
                                @endif

                                @if (! $closing || $item['mismatch'])
                                    @can('administer-fees')
                                        <div x-data="{ open: false }" x-id="['handover-title']" @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }"
                                             x-effect="if (open) $nextTick(() => $refs.note?.focus())">
                                            <button type="button" x-ref="trigger" @click="open = true" aria-haspopup="dialog" class="btn btn-primary btn-sm">
                                                {{ $closing ? __('Confirm New Hand-over') : __('Confirm Hand-over') }}
                                            </button>

                                            {{-- Confirmation dialog --}}
                                            <div x-show="open" x-cloak x-transition.opacity.duration.200ms class="dialog-backdrop">
                                                <div x-show="open" x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                                                     role="dialog" aria-modal="true" :aria-labelledby="$id('handover-title')" class="dialog-panel max-w-md" @click.outside="open = false">
                                                    <h3 :id="$id('handover-title')" class="text-lg font-semibold text-ink">{{ __('Confirm Cash Hand-over') }}</h3>
                                                    <p class="mt-2 text-sm text-muted">
                                                        @php
                                                            $handOverValues = [
                                                                'name' => e($user?->name),
                                                                'date' => e($day),
                                                                'total' => e($money($item['total'])),
                                                                'difference' => e($money(abs($item['difference']))),
                                                                'earlier' => $closing ? e($money($closing->cash_total)) : '',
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
                                                    <form method="POST" action="{{ route('admin.fees.reports.hand-over') }}" class="mt-5 space-y-4">
                                                        @csrf
                                                        <input type="hidden" name="user_id" value="{{ $userId }}">
                                                        <input type="hidden" name="closed_on" value="{{ $date->format('Y-m-d') }}">

                                                        <div>
                                                            <label for="note-{{ $userId }}" class="form-label">{{ __('Note / Remarks (Optional)') }}</label>
                                                            <input type="text" id="note-{{ $userId }}" x-ref="note" name="note" class="form-input" placeholder="{{ __('e.g. Deposited in safe') }}">
                                                        </div>

                                                        <div class="flex justify-end gap-3 pt-2">
                                                            <button type="button" @click="open = false; $refs.trigger.focus()" class="btn btn-secondary">{{ __('Cancel') }}</button>
                                                            <button type="submit" class="btn btn-primary">{{ __('Confirm Received') }}</button>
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
                            <details class="group mt-3 text-xs text-muted">
                                <summary class="inline-flex cursor-pointer items-center gap-1 font-medium text-ink">
                                    <x-heroicon-m-chevron-right class="size-4 text-muted transition-transform duration-150 group-open:rotate-90" aria-hidden="true" />
                                    {{ __('Hand-over history (:count)', ['count' => $item['history']->count()]) }}
                                </summary>
                                <ul class="mt-2 space-y-1 pl-5">
                                    @foreach ($item['history'] as $entry)
                                        <li>{{ __(':date: :amount (:receipts) to :name', ['date' => \App\Support\NepaliDate::format($entry->handed_over_at, withTime: true), 'amount' => $money($entry->cash_total), 'receipts' => trans_choice(':count receipt|:count receipts', $entry->receipt_count), 'name' => $entry->receiver?->name]) }}@if ($entry->note) — “{{ $entry->note }}”@endif</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($cashPayments->isNotEmpty())
        <section class="card table-stack relative mb-6" aria-labelledby="h-receipts-list">
            <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0"><h2 id="h-receipts-list" class="card-title">{{ __('Cash Receipts on :date', ['date' => $day]) }}</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Receipt No') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Student') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Collector') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Amount') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($cashPayments as $p)
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-medium whitespace-nowrap tabular-nums text-ink">{{ $p->receipt_no }}</span>
                                    @if ($lateEntries->contains('id', $p->id))
                                        <span class="badge badge-danger ml-1" title="{{ __('Entered :date', ['date' => \App\Support\NepaliDate::format($p->created_at, withTime: true)]) }}">{{ __('Entered after hand-over') }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-medium text-ink">{{ $p->student?->fullName() }}</span>
                                    <span class="block text-xs text-muted tabular-nums">{{ $p->student?->admission_no }}</span>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $p->receiver?->name }}</td>
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $money($p->amount) }}</td>
                                <td class="px-5 py-3"><div class="flex justify-end gap-3"><a href="{{ route('admin.fees.receipts.show', $p) }}" class="link-action" target="_blank">{{ __('View') }}</a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($qrPayments->isNotEmpty())
        <section class="card table-stack relative mb-6" aria-labelledby="h-qr-list">
            <div class="card-header max-sm:border-0 max-sm:px-0 max-sm:pt-0">
                <div class="min-w-0">
                    <h2 id="h-qr-list" class="card-title">{{ __('QR / Wallet Receipts on :date', ['date' => $day]) }}</h2>
                    <p class="card-subtitle">{{ __('Not cash: paid straight into the school\'s account, so not part of any hand-over. Match the transaction IDs against the merchant statement.') }}</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Receipt No') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Student') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Transaction ID') }}</th>
                            <th scope="col" class="px-5 py-3 font-medium">{{ __('Collector') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">{{ __('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($qrPayments as $p)
                            <tr>
                                <td class="px-5 py-3 whitespace-nowrap"><a href="{{ route('admin.fees.receipts.show', $p) }}" class="link-action tabular-nums">{{ $p->receipt_no }}</a></td>
                                <td class="px-5 py-3 font-medium text-ink">{{ $p->student?->fullName() }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-muted">{{ $p->reference }}</td>
                                <td class="px-5 py-3 text-muted">{{ $p->receiver?->name }}</td>
                                <td class="px-5 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ $money($p->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($cashRefunds->isNotEmpty())
        <section class="card" aria-labelledby="h-refunds">
            <div class="card-header">
                <div class="min-w-0">
                    <h2 id="h-refunds" class="card-title">{{ __('Advance refunded in cash on :date: :amount', ['date' => $day, 'amount' => $money((int) -$cashRefunds->sum('amount'))]) }}</h2>
                    <p class="card-subtitle">{{ __('Paid out by a school admin; not taken from the collectors\' cash above.') }}</p>
                </div>
            </div>
            <ul class="divide-y divide-line-soft text-sm">
                @foreach ($cashRefunds as $refund)
                    <li class="flex flex-wrap items-baseline justify-between gap-2 px-5 py-3">
                        <span class="text-ink">{{ $refund->student?->fullName() }} <span class="text-xs text-muted">· {{ $refund->note }} · {{ __('by :name', ['name' => $refund->creator?->name]) }}</span></span>
                        <span class="font-semibold tabular-nums text-ink">{{ $money(abs($refund->amount)) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
