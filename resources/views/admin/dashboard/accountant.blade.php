{{--
    The accountant's dashboard (RoleDashboard::accountant): greeting, the counter's figures, the last 30 days of
    collection, today by payment method, the largest dues, deposits waiting for approval and quick actions.
    Amounts are paisa.
--}}
@use('App\Services\Fees\Money')
@php
    $counter = $accountant;
    $summary = [];
    if ($counter) {
        $summary[] = ['icon' => 'banknotes', 'text' => trans_choice(':amount collected today in :count receipt|:amount collected today in :count receipts', $counter['receipts'], ['amount' => Money::whole($counter['collected'])])];
        if ($counter['pendingDeposits'] > 0) {
            $summary[] = ['icon' => 'clock', 'text' => trans_choice(':count deposit waiting for approval|:count deposits waiting for approval', $counter['pendingDeposits'])];
        }
        $summary[] = ['icon' => 'calendar', 'text' => __(':amount in :month', ['amount' => Money::whole($counter['month']), 'month' => $counter['monthLabel']])];
    }
    $methodMax = $counter ? max(1, collect($counter['byMethod'])->max('amount') ?? 1) : 1;
@endphp

@include('admin.dashboard.greeting', ['summary' => $summary])

@if ($counter)
    <section class="mb-6" aria-labelledby="dash-fees">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 id="dash-fees" class="text-lg font-semibold text-ink">{{ __('Fees today') }}</h2>
            <a href="{{ route('admin.fees.index') }}" class="btn btn-primary"><x-heroicon-o-banknotes class="size-4" aria-hidden="true" /> {{ __('Collect fees') }}</a>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.kpi :label="__('Collected today')" :value="Money::whole($counter['collected'])" icon="banknotes" :href="route('admin.fees.receipts.index')">
                <p>{{ trans_choice(':count receipt|:count receipts', $counter['receipts'], ['count' => $counter['receipts']]) }}</p>
                <p>{{ __('by you: :amount', ['amount' => Money::whole($counter['mine'])]) }}</p>
                @if ($feeTrend)
                    <x-slot:trend>
                        <x-admin.sparkline type="bar" :values="array_slice($feeTrend['values'], -14)" :label="__('Fees collected per day, last two weeks')" class="h-9" />
                    </x-slot:trend>
                @endif
            </x-admin.kpi>
            <x-admin.kpi :label="__('This month')" :value="Money::whole($counter['month'])" icon="calendar" :href="route('admin.fees.reports.collection')">
                <p>{{ $counter['monthLabel'] }}</p>
            </x-admin.kpi>
            <x-admin.kpi :label="__('Waiting for approval')" :value="$counter['pendingDeposits']" icon="clock" :href="route('admin.fees.receipts.index', ['state' => 'pending'])">
                <p>{{ __('Bank deposits, cheques and QR receipts') }}</p>
            </x-admin.kpi>
            <x-admin.kpi :label="__('Dues still to collect')" :value="Money::whole($counter['outstanding'])" icon="scale" :href="route('admin.fees.reports.dues')">
                <p>{{ trans_choice(':count student owes|:count students owe', $counter['studentsOwing'], ['count' => $counter['studentsOwing']]) }}</p>
                @if ($counter['overdue'] > 0)
                    <p class="font-medium text-red-700">{{ __(':amount past the due date', ['amount' => Money::whole($counter['overdue'])]) }}</p>
                @endif
            </x-admin.kpi>
        </div>
    </section>

    <div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
        @if ($feeTrend)
            <x-admin.chart class="xl:col-span-8" :title="__('Fee collection, last :count days', ['count' => \App\Services\Dashboard\SchoolOverview::FEE_DAYS])"
                :description="__('Approved payments per day, in rupees.')" format="rs" height="h-56" :tools="false"
                :figure="Money::whole($feeTrend['total'])" :link="route('admin.fees.reports.collection')" :link-label="__('Collection report')"
                :empty="$feeTrend['total'] === 0 ? __('No fees collected in the last 30 days.') : false"
                :config="['type' => 'bar', 'data' => ['labels' => $feeTrend['labels'], 'datasets' => [['label' => __('Collected'), 'data' => $feeTrend['values'],
                        'backgroundColor' => 'var(--viz-brand)', 'borderRadius' => 3, 'borderSkipped' => 'start', 'maxBarThickness' => 18]]],
                    'options' => ['plugins' => ['legend' => ['display' => false]],
                        'scales' => ['x' => ['grid' => ['display' => false], 'ticks' => ['maxRotation' => 0, 'autoSkipPadding' => 12]], 'y' => ['beginAtZero' => true, 'border' => ['display' => false], 'ticks' => ['maxTicksLimit' => 5]]]]]"
                :table="['head' => [__('Date'), __('Collected')], 'rows' => collect($feeTrend['dates'])->zip($feeTrend['values'])->map(fn ($r) => [$r[0], __('Rs. :amount', ['amount' => number_format($r[1], 2)])])->all()]" />
        @endif

        <section @class(['card h-full', 'xl:col-span-4' => $feeTrend, 'xl:col-span-12' => ! $feeTrend]) aria-labelledby="dash-methods">
            <div class="card-header"><h2 id="dash-methods" class="card-title">{{ __('Today by payment method') }}</h2></div>
            @if ($counter['byMethod'] === [])
                <div class="flex flex-col items-center px-5 py-10 text-center">
                    <span class="empty-state-icon"><x-heroicon-o-banknotes class="size-6" aria-hidden="true" /></span>
                    <p class="mt-3 text-sm text-muted">{{ __('No payments yet today.') }}</p>
                </div>
            @else
                <ul class="space-y-4 p-5">
                    @foreach ($counter['byMethod'] as $method)
                        <li>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="font-medium text-ink">{{ $method['method'] }}</span>
                                <span class="font-semibold text-ink tabular-nums">{{ Money::whole($method['amount']) }}</span>
                            </div>
                            <div class="mt-1.5 flex items-center gap-3">
                                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    <span class="block h-full rounded-full bg-brand" style="width: {{ round($method['amount'] / $methodMax * 100, 1) }}%"></span>
                                </span>
                                <span class="w-20 shrink-0 text-right text-xs text-muted">{{ trans_choice(':count receipt|:count receipts', $method['receipts'], ['count' => $method['receipts']]) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
        <section class="card h-full xl:col-span-7" aria-labelledby="dash-top-dues">
            <div class="card-header">
                <h2 id="dash-top-dues" class="card-title">{{ __('Largest dues') }}</h2>
                <a href="{{ route('admin.fees.reports.dues') }}" class="card-link">{{ __('Outstanding dues') }}</a>
            </div>
            @if ($counter['topDues']->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-muted">{{ __('Nobody owes the school anything.') }}</p>
            @else
                <ul class="divide-y divide-line-soft">
                    @foreach ($counter['topDues'] as $row)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-ink">{{ $row['student']->fullName() }}</span>
                                <span class="block truncate text-xs text-muted">{{ $row['class'] ?? '—' }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-3">
                                <span class="text-sm font-semibold text-ink tabular-nums">{{ Money::whole($row['due']) }}</span>
                                <a href="{{ $row['url'] }}" class="btn btn-secondary btn-sm">{{ __('Collect') }}</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card h-full xl:col-span-5" aria-labelledby="dash-pending">
            <div class="card-header">
                <h2 id="dash-pending" class="card-title">{{ __('Waiting for approval') }}</h2>
                @if ($counter['pendingDeposits'] > 0)<span class="badge badge-warning tabular-nums">{{ $counter['pendingDeposits'] }}</span>@endif
            </div>
            @if ($counter['pending']->isEmpty())
                <div class="flex flex-col items-center px-5 py-10 text-center">
                    <span class="grid size-11 place-items-center rounded-full bg-emerald-50 text-emerald-700"><x-heroicon-o-check class="size-5" aria-hidden="true" /></span>
                    <p class="mt-3 text-sm text-muted">{{ __('No receipts are waiting for approval.') }}</p>
                </div>
            @else
                <ul class="divide-y divide-line-soft">
                    @foreach ($counter['pending'] as $payment)
                        <li>
                            <a href="{{ route('admin.fees.receipts.show', $payment) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors duration-150 hover:bg-slate-50/80">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-ink">{{ $payment->student?->fullName() ?? __('Student') }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $payment->method->shortLabel() }}, {{ $payment->receipt_no }}</span>
                                </span>
                                <span class="shrink-0 text-sm font-semibold text-ink tabular-nums">{{ Money::whole($payment->amount) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endif

@include('admin.dashboard.actions', ['columns' => 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-5'])
