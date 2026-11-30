@extends('layouts.console')

@section('title', __('Overview'))

@section('content')
    <x-admin.page-header :title="__('Overview')">
        <a href="{{ route('console.schools.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a school') }}</a>
    </x-admin.page-header>

    @php
        // The first five figures count schools by status; the rest are things to follow up.
        $schoolCounts = array_slice($stats, 0, 5, true);
        $followUps = array_slice($stats, 5, null, true);
    @endphp
    <div class="mb-4 grid grid-cols-2 gap-4 sm:grid-cols-5">
        @foreach ($schoolCounts as $label => $value)
            <div @class(['card kpi', 'col-span-2 sm:col-span-1' => $loop->first])>
                <p class="kpi-label">{{ __($label) }}</p>
                <p class="kpi-value">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>

    @php
        $a = $analytics;
        $barCfg = fn ($labels, $values, $label, $color, $extra = []) => array_replace_recursive(['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => [['label' => $label, 'data' => $values, 'backgroundColor' => $color, 'borderRadius' => 4, 'borderSkipped' => 'start', 'maxBarThickness' => 32]]],
            'options' => ['plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]]], $extra);
        $rows = fn ($labels, $values, $fmt = null) => collect($labels)->zip($values)->map(fn ($r) => [$r[0], $fmt ? $fmt($r[1]) : $r[1]])->all();
        $moduleLabels = array_map(fn ($label) => __($label), $a['modules']['labels']);
    @endphp

    <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($followUps as $label => $value)
            <div class="card kpi">
                <p class="kpi-label">{{ __($label) }}</p>
                <p class="kpi-value">{{ number_format($value) }}</p>
            </div>
        @endforeach
        <div class="card kpi col-span-2 lg:col-span-1">
            <p class="kpi-label">{{ __('Yearly run-rate (active plans)') }}</p>
            <p class="kpi-value break-words">{{ __('Rs. :amount', ['amount' => number_format($a['revenue']['run_rate'])]) }}</p>
        </div>
        <div class="card kpi col-span-2 lg:col-span-1">
            <p class="kpi-label">{{ __('Unpaid') }}</p>
            <p class="kpi-value break-words">{{ \App\Services\Fees\Money::format($a['revenue']['unpaid']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Parents with app access') }}</p>
            <p class="kpi-value">{{ number_format($a['app']['guardians_with_pin']) }} <span class="text-sm font-normal tracking-normal text-muted">{{ __('of :total', ['total' => number_format($a['app']['guardians'])]) }}</span></p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Parents active (30 days)') }}</p>
            <p class="kpi-value">{{ number_format($a['app']['guardians_active_30d']) }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-admin.chart :title="__('Revenue collected')" :description="__('Paid school invoices per month, in rupees.')" format="rs"
            :empty="array_sum($a['revenue']['values']) == 0 ? __('No invoices paid in the last 12 months.') : false"
            :config="$barCfg($a['revenue']['labels'], $a['revenue']['values'], __('Revenue'), 'var(--viz-series-1)')"
            :table="['head' => [__('Month'), __('Revenue')], 'rows' => $rows($a['revenue']['labels'], $a['revenue']['values'], fn ($v) => __('Rs. :amount', ['amount' => number_format($v, 2)]))]" />
        <x-admin.chart :title="__('New schools')" :description="__('Schools added per month.')"
            :config="$barCfg($a['growth']['labels'], $a['growth']['values'], __('New schools'), 'var(--viz-series-3)')"
            :table="['head' => [__('Month'), __('New schools')], 'rows' => $rows($a['growth']['labels'], $a['growth']['values'])]" />
        <x-admin.chart class="lg:col-span-2" height="h-96" :title="__('Module usage')" :description="__('Open schools (:count) using each module.', ['count' => $a['modules']['schools']])"
            :empty="$a['modules']['schools'] === 0"
            :config="$barCfg($moduleLabels, $a['modules']['values'], __('Schools'), 'var(--viz-series-1)', ['options' => ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['display' => true]], 'y' => ['grid' => ['display' => false]]]]])"
            :table="['head' => [__('Module'), __('Schools')], 'rows' => $rows($moduleLabels, $a['modules']['values'])]" />
    </div>

    <section class="mt-8" aria-labelledby="h-recent-schools">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 id="h-recent-schools" class="card-title">{{ __('Recently added schools') }}</h2>
            <a href="{{ route('console.schools.index') }}" class="card-link">{{ __('All schools') }} <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" /></a>
        </div>
        @include('console.schools.table', ['schools' => $recent])
    </section>
@endsection
