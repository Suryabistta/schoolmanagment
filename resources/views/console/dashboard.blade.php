@extends('layouts.console')

@section('title', __('Overview'))

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">{{ __('Overview') }}</h1>
        <a href="{{ route('console.schools.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a school') }}</a>
    </div>

    <dl class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="panel p-4">
                <dt class="text-sm text-muted">{{ __($label) }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-ink tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @php
        $a = $analytics;
        $barCfg = fn ($labels, $values, $label, $color, $extra = []) => array_replace_recursive(['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => [['label' => $label, 'data' => $values, 'backgroundColor' => $color, 'borderRadius' => 4, 'borderSkipped' => 'start', 'maxBarThickness' => 32]]],
            'options' => ['plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]]], $extra);
        $rows = fn ($labels, $values, $fmt = null) => collect($labels)->zip($values)->map(fn ($r) => [$r[0], $fmt ? $fmt($r[1]) : $r[1]])->all();
        $moduleLabels = array_map(fn ($label) => __($label), $a['modules']['labels']);
    @endphp

    <dl class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="panel p-4"><dt class="text-sm text-muted">{{ __('Yearly run-rate (active plans)') }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ __('Rs. :amount', ['amount' => number_format($a['revenue']['run_rate'])]) }}</dd></div>
        <div class="panel p-4"><dt class="text-sm text-muted">{{ __('Unpaid invoices') }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ \App\Services\Fees\Money::format($a['revenue']['unpaid']) }}</dd></div>
        <div class="panel p-4"><dt class="text-sm text-muted">{{ __('Parents with app access') }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ number_format($a['app']['guardians_with_pin']) }} <span class="text-sm font-normal text-muted">{{ __('of :total', ['total' => number_format($a['app']['guardians'])]) }}</span></dd></div>
        <div class="panel p-4"><dt class="text-sm text-muted">{{ __('Parents active (30 days)') }}</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ number_format($a['app']['guardians_active_30d']) }}</dd></div>
    </dl>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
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

    <h2 class="mt-10 text-lg font-semibold text-ink">{{ __('Recently added schools') }}</h2>
    @include('console.schools.table', ['schools' => $recent])
@endsection
