@extends('layouts.admin')

@section('title', __('Fee Collection Report'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Collection Report')]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Fee Collection Report') }}</h1>
            <p class="text-sm text-muted">{{ __('Summary of fee receipts collected between :from and :to.', ['from' => \App\Support\NepaliDate::format($from), 'to' => \App\Support\NepaliDate::format($to)]) }}</p>
        </div>
        <div>
            <a href="{{ route('admin.fees.reports.collection', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-secondary">
                <x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />
                <span>{{ __('Export CSV') }}</span>
            </a>
        </div>
    </div>

    @include('admin.fees._nav')

    {{-- Collection Summary Cards --}}
    @php $byMethod = fn (string ...$methods) => \App\Services\Fees\Money::format((int) collect($methods)->sum(fn ($m) => (int) ($methodsTotal[$m] ?? 0))); @endphp
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="panel p-4 bg-brand-50/50 border-brand-200">
            <span class="block text-xs font-semibold uppercase tracking-wider text-brand-800">{{ __('Total Collected') }}</span>
            <span class="mt-1 block text-2xl font-extrabold text-brand-900">{{ \App\Services\Fees\Money::format((int) $totalCollected) }}</span>
            <span class="text-xs text-brand-700">{{ __('All payment modes') }}</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('Cash') }}</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('cash') }}</span>
            <span class="text-xs text-muted">{{ __('Counter cash, handed over daily') }}</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('QR / Wallet') }}</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('qr') }}</span>
            <span class="text-xs text-muted">{{ __('Fonepay and wallets at the counter (not cash)') }}</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('Bank Deposits / Cheques') }}</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('bank', 'cheque') }}</span>
            <span class="text-xs text-muted">{{ __('Verified bank receipts') }}</span>
        </div>
        <div class="panel p-4">
            <span class="block text-xs font-medium uppercase tracking-wider text-muted">{{ __('Online (eSewa / Khalti)') }}</span>
            <span class="mt-1 block text-xl font-bold text-ink">{{ $byMethod('esewa', 'khalti') }}</span>
            <span class="text-xs text-muted">{{ __('Digital gateway payments') }}</span>
        </div>
    </div>

    @if ($excessCount > 0)
        <div class="panel mb-4 border-violet-200 bg-violet-50 p-4 text-sm text-violet-900">
            {!! __('<strong>:amount received above the dues</strong> on :count receipt(s) in this period (included in the total above) was kept as the students\' advance for their next invoices.', ['amount' => e(\App\Services\Fees\Money::format($excessTotal)), 'count' => e($excessCount)]) !!}
            <a href="{{ route('admin.fees.reports.dues') }}" class="text-link hover:underline">{{ __('See advance held') }}</a>
        </div>
    @endif
    @if ($testCount > 0)
        <div class="panel mb-4 border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            {!! __('<strong>TEST:</strong> :count test-mode (sandbox) payment(s) of :amount are listed below marked TEST. No real money was received; they are left out of every total and the CSV export.', ['count' => e($testCount), 'amount' => e(\App\Services\Fees\Money::format($testTotal))]) !!}
        </div>
    @endif

    {{-- Filters --}}
    <div class="panel mb-6 p-4">
        <form method="GET" action="{{ route('admin.fees.reports.collection') }}" class="flex flex-wrap items-center gap-3">
            <x-admin.date-field name="from" id="from" :label="__('From:')" :value="$from" layout="inline" required />
            <x-admin.date-field name="to" id="to" :label="__('To:')" :value="$to" layout="inline" required />
            <div class="w-auto">
                <label for="collection-method" class="sr-only">{{ __('Payment method') }}</label>
                <select id="collection-method" name="method" class="form-input w-auto text-xs">
                    <option value="">{{ __('All payment methods') }}</option>
                    @foreach ($methods as $m)
                        <option value="{{ $m->value }}" @selected($method === $m->value)>{{ $m->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <label for="collection-collector" class="sr-only">{{ __('Collector') }}</label>
                <select id="collection-collector" name="collector" class="form-input w-auto text-xs">
                    <option value="">{{ __('All collectors / online') }}</option>
                    @foreach ($collectors as $cId => $cName)
                        <option value="{{ $cId }}" @selected($collectorId == $cId)>{{ $cName }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Filter') }}</button>
            <a href="{{ route('admin.fees.reports.collection') }}" class="btn btn-secondary btn-sm">{{ __('Reset') }}</a>
        </form>
    </div>

    @if ($payments->isEmpty())
        <x-admin.empty :title="__('No collections recorded in this period')" icon="calendar">
            {{ __('No fee payments were recorded between :from and :to.', ['from' => \App\Support\NepaliDate::format($from), 'to' => \App\Support\NepaliDate::format($to)]) }}
        </x-admin.empty>
    @else
        <div class="panel overflow-hidden table-stack relative">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-medium uppercase text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('Receipt No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Date') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Student Name') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Admission No') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Method') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Reference') }}</th>
                            <th scope="col" class="px-4 py-3">{{ __('Collected By') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($payments as $payment)
                            <tr class="hover:bg-surface/50 {{ $payment->isTest() ? 'opacity-60' : '' }}">
                                <td class="px-4 py-3 font-mono font-medium text-ink">
                                    {{ $payment->receipt_no }}
                                    @include('admin.fees.receipts._flags', ['receipt' => $payment])
                                </td>
                                <td class="px-4 py-3 text-muted text-xs">{{ \App\Support\NepaliDate::format($payment->paid_on) }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $payment->student?->fullName() }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-muted">{{ $payment->student?->admission_no }}</td>
                                <td class="px-4 py-3 text-xs text-muted font-medium">{{ $payment->method->shortLabel() }}</td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $payment->reference ?? '—' }}</td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $payment->receiver?->name ?? __('Online Payment') }}</td>
                                <td class="px-4 py-3 text-right font-bold text-ink">{{ \App\Services\Fees\Money::format($payment->amount) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.fees.receipts.show', $payment) }}" class="text-link hover:underline text-xs" target="_blank">{{ __('View') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="border-t border-line px-4 py-3">{{ $payments->links() }}</div>
            @endif
        </div>
    @endif
@endsection
