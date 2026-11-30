@extends('layouts.admin')

@section('title', __('Fee Collection Report'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Fees'), 'url' => route('admin.fees.index')], ['label' => __('Collection Report')]]" />
@endsection

@php $byMethod = fn (string ...$methods) => \App\Services\Fees\Money::format((int) collect($methods)->sum(fn ($m) => (int) ($methodsTotal[$m] ?? 0))); @endphp

@section('content')
    <x-admin.page-header :title="__('Fee Collection Report')" :description="__('Summary of fee receipts collected between :from and :to.', ['from' => \App\Support\NepaliDate::format($from), 'to' => \App\Support\NepaliDate::format($to)])">
        <a href="{{ route('admin.fees.reports.collection', array_merge(request()->query(), ['export' => 'csv'])) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="card kpi sm:col-span-2 lg:col-span-1 lg:row-span-2 lg:justify-center">
            <p class="kpi-label">{{ __('Total Collected') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ \App\Services\Fees\Money::format((int) $totalCollected) }}</p>
            <p class="kpi-note">{{ __('All payment modes') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Cash') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $byMethod('cash') }}</p>
            <p class="kpi-note">{{ __('Counter cash, handed over daily') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('QR / Wallet') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $byMethod('qr') }}</p>
            <p class="kpi-note">{{ __('Fonepay and wallets at the counter (not cash)') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Bank Deposits / Cheques') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $byMethod('bank', 'cheque') }}</p>
            <p class="kpi-note">{{ __('Verified bank receipts') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Online (eSewa / Khalti)') }}</p>
            <p class="kpi-value whitespace-nowrap">{{ $byMethod('esewa', 'khalti') }}</p>
            <p class="kpi-note">{{ __('Digital gateway payments') }}</p>
        </div>
    </div>

    @if ($excessCount > 0)
        <p class="mb-6 rounded-(--radius-control) border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            {!! __('<strong>:amount received above the dues</strong> on :count receipt(s) in this period (included in the total above) was kept as the students\' advance for their next invoices.', ['amount' => e(\App\Services\Fees\Money::format($excessTotal)), 'count' => e($excessCount)]) !!}
            <a href="{{ route('admin.fees.reports.dues') }}" class="font-medium text-link hover:underline">{{ __('See advance held') }}</a>
        </p>
    @endif
    @if ($testCount > 0)
        <p class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {!! __('<strong>TEST:</strong> :count test-mode (sandbox) payment(s) of :amount are listed below marked TEST. No real money was received; they are left out of every total and the CSV export.', ['count' => e($testCount), 'amount' => e(\App\Services\Fees\Money::format($testTotal))]) !!}
        </p>
    @endif

    <form method="GET" action="{{ route('admin.fees.reports.collection') }}" class="toolbar items-start">
        <x-admin.date-field name="from" id="from" :label="__('From:')" :value="$from" layout="inline" required />
        <x-admin.date-field name="to" id="to" :label="__('To:')" :value="$to" layout="inline" required />
        <label for="collection-method" class="sr-only">{{ __('Payment method') }}</label>
        <select id="collection-method" name="method" class="form-select">
            <option value="">{{ __('All payment methods') }}</option>
            @foreach ($methods as $m)
                <option value="{{ $m->value }}" @selected($method === $m->value)>{{ $m->label() }}</option>
            @endforeach
        </select>
        <label for="collection-collector" class="sr-only">{{ __('Collector') }}</label>
        <select id="collection-collector" name="collector" class="form-select">
            <option value="">{{ __('All collectors / online') }}</option>
            @foreach ($collectors as $cId => $cName)
                <option value="{{ $cId }}" @selected($collectorId == $cId)>{{ $cName }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->hasAny(['from', 'to', 'method', 'collector']))
            <a href="{{ route('admin.fees.reports.collection') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($payments->isEmpty())
        <x-admin.empty :title="__('No collections recorded in this period')" icon="calendar">
            {{ __('No fee payments were recorded between :from and :to.', ['from' => \App\Support\NepaliDate::format($from), 'to' => \App\Support\NepaliDate::format($to)]) }}
        </x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Receipt No') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Date') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Method') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Collected By') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Amount') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($payments as $payment)
                <tr @class(['opacity-60' => $payment->isTest()])>
                    <td class="px-4 py-3">
                        <span class="font-medium whitespace-nowrap tabular-nums text-ink">{{ $payment->receipt_no }}</span>
                        @if ($payment->isTest() || $payment->hasExcess())
                            <span class="mt-1 flex flex-wrap gap-1">@include('admin.fees.receipts._flags', ['receipt' => $payment])</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ \App\Support\NepaliDate::format($payment->paid_on) }}</td>
                    <td class="px-4 py-3">
                        <span class="font-medium text-ink">{{ $payment->student?->fullName() }}</span>
                        <span class="block text-xs text-muted tabular-nums">{{ $payment->student?->admission_no }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-ink">{{ $payment->method->shortLabel() }}</span>
                        @if ($payment->reference)<span class="block max-w-40 truncate text-xs text-muted">{{ $payment->reference }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $payment->receiver?->name ?? __('Online Payment') }}</td>
                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums text-ink">{{ \App\Services\Fees\Money::format($payment->amount) }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3"><a href="{{ route('admin.fees.receipts.show', $payment) }}" class="link-action" target="_blank">{{ __('View') }}</a></div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        @if ($payments->hasPages())
            <div class="mt-6">{{ $payments->links() }}</div>
        @endif
    @endif
@endsection
