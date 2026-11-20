@extends('layouts.admin')

@section('title', 'Daily Cash Book')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Fees', 'url' => route('admin.fees.index')], ['label' => 'Cash Book']]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">Daily Cash Book: {{ $date->format('Y-m-d') }}</h1>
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
            <span class="block text-xs font-semibold uppercase tracking-wider text-muted">Total Counter Cash on {{ $date->format('Y-m-d') }}</span>
            <span class="mt-1 block text-3xl font-extrabold text-ink">Rs {{ \App\Services\Fees\Money::format($totalCash) }}</span>
            <span class="text-xs text-muted">{{ $cashPayments->count() }} cash receipts issued</span>
        </div>
    </div>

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
                    <div class="py-4 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="block font-bold text-ink">{{ $user?->name ?? 'Unknown user' }}</span>
                            <span class="block text-xs text-muted">{{ $user?->email }}</span>
                            <div class="mt-1 flex items-center gap-3 text-xs">
                                <span>Cash collected: <strong class="text-ink">Rs {{ \App\Services\Fees\Money::format($item['total']) }}</strong></span>
                                <span>Receipts: <strong class="text-ink">{{ $item['count'] }}</strong></span>
                            </div>
                        </div>

                        <div>
                            @if ($closing && $closing->handed_over_at)
                                <div class="text-right">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                        Handed over to {{ $closing->receiver?->name }}
                                    </span>
                                    <span class="block text-xs text-muted mt-0.5">{{ $closing->handed_over_at->format('Y-m-d H:i') }}</span>
                                    @if ($closing->note)
                                        <span class="block text-xs italic text-muted mt-0.5">"{{ $closing->note }}"</span>
                                    @endif
                                </div>
                            @else
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                        Pending Hand-over
                                    </span>

                                    @can('administer-fees')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = true" class="btn btn-primary text-xs">
                                                Confirm Hand-over
                                            </button>

                                            {{-- Confirmation Modal --}}
                                            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/40 p-4">
                                                <div class="panel max-w-md w-full p-5" @click.outside="open = false">
                                                    <h3 class="font-bold text-ink text-base">Confirm Cash Hand-over</h3>
                                                    <p class="text-xs text-muted mt-1">
                                                        Confirm that you have received <strong>Rs {{ \App\Services\Fees\Money::format($item['total']) }}</strong>
                                                        cash from <strong>{{ $user?->name }}</strong> for {{ $date->format('Y-m-d') }}.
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
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Detailed Cash Receipts Table --}}
    @if ($cashPayments->isNotEmpty())
        <section class="panel overflow-hidden" aria-labelledby="h-receipts-list">
            <div class="p-4 border-b border-line bg-surface">
                <h2 id="h-receipts-list" class="font-semibold text-ink text-sm">Cash Receipts on {{ $date->format('Y-m-d') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Receipt No</th>
                            <th scope="col" class="px-4 py-2.5">Student</th>
                            <th scope="col" class="px-4 py-2.5">Admission No</th>
                            <th scope="col" class="px-4 py-2.5">Collector</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Amount (Rs)</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($cashPayments as $p)
                            <tr>
                                <td class="px-4 py-2 font-mono font-medium text-ink">{{ $p->receipt_no }}</td>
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
@endsection
