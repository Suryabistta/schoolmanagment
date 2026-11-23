@extends('layouts.console')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight text-ink">Overview</h1>
        <a href="{{ route('console.schools.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a school</a>
    </div>

    <dl class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="panel p-4">
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-ink tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @php
        $a = $analytics;
        $barCfg = fn ($labels, $values, $label, $color, $extra = []) => array_replace_recursive(['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => [['label' => $label, 'data' => $values, 'backgroundColor' => $color, 'borderRadius' => 4, 'borderSkipped' => 'start', 'maxBarThickness' => 32]]],
            'options' => ['plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]]], $extra);
        $rows = fn ($labels, $values, $fmt = null) => collect($labels)->zip($values)->map(fn ($r) => [$r[0], $fmt ? $fmt($r[1]) : $r[1]])->all();
    @endphp

    <dl class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="panel p-4"><dt class="text-sm text-muted">Yearly run-rate (active plans)</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">Rs. {{ number_format($a['revenue']['run_rate']) }}</dd></div>
        <div class="panel p-4"><dt class="text-sm text-muted">Unpaid invoices</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ \App\Services\Fees\Money::format($a['revenue']['unpaid']) }}</dd></div>
        <div class="panel p-4"><dt class="text-sm text-muted">Parents with app access</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ number_format($a['app']['guardians_with_pin']) }} <span class="text-sm font-normal text-muted">of {{ number_format($a['app']['guardians']) }}</span></dd></div>
        <div class="panel p-4"><dt class="text-sm text-muted">Parents active (30 days)</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ number_format($a['app']['guardians_active_30d']) }}</dd></div>
    </dl>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-admin.chart title="Revenue collected" description="Paid school invoices per month, in rupees." format="rs"
            :empty="array_sum($a['revenue']['values']) == 0 ? 'No invoices paid in the last 12 months.' : false"
            :config="$barCfg($a['revenue']['labels'], $a['revenue']['values'], 'Revenue', 'var(--viz-series-1)')"
            :table="['head' => ['Month', 'Revenue'], 'rows' => $rows($a['revenue']['labels'], $a['revenue']['values'], fn ($v) => 'Rs. '.number_format($v, 2))]" />
        <x-admin.chart title="New schools" description="Schools added per month."
            :config="$barCfg($a['growth']['labels'], $a['growth']['values'], 'New schools', 'var(--viz-series-3)')"
            :table="['head' => ['Month', 'New schools'], 'rows' => $rows($a['growth']['labels'], $a['growth']['values'])]" />
        <x-admin.chart class="lg:col-span-2" height="h-96" title="Module usage" description="Open schools ({{ $a['modules']['schools'] }}) using each module."
            :empty="$a['modules']['schools'] === 0"
            :config="$barCfg($a['modules']['labels'], $a['modules']['values'], 'Schools', 'var(--viz-series-1)', ['options' => ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['display' => true]], 'y' => ['grid' => ['display' => false]]]]])"
            :table="['head' => ['Module', 'Schools'], 'rows' => $rows($a['modules']['labels'], $a['modules']['values'])]" />
    </div>

    <h2 class="mt-10 text-lg font-semibold text-ink">Recently added schools</h2>
    @include('console.schools.table', ['schools' => $recent])
@endsection
