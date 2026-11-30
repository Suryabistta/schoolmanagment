@extends('layouts.admin')

@section('title', __('Analytics'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Analytics')]]" />@endsection

@php
    $bar = fn (array $labels, array $datasets, array $extra = []) => ['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => $datasets],
        'options' => array_replace_recursive(['plugins' => ['legend' => ['display' => count($datasets) > 1, 'position' => 'bottom']], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]], $extra)];
    $ds = fn (string $label, array $data, string|array $color, array $extra = []) => ['label' => $label, 'data' => $data, 'backgroundColor' => $color, 'borderColor' => $color, 'borderRadius' => 4, 'borderSkipped' => 'start', 'maxBarThickness' => 36, ...$extra];
@endphp

@section('content')
    <x-admin.page-header :title="__('Analytics')" :description="__('Attendance, fees, enrollment, results, admissions and app use. Updated every 10 minutes.')" />

    <div class="mb-6">
        @include('admin.partials.kpis', ['kpis' => $kpis])
    </div>

    <form method="GET" class="toolbar" aria-label="{{ __('Filters') }}">
        @if ($classes)
            <label for="f-class" class="sr-only">{{ __('Class') }}</label>
            <select id="f-class" name="class" class="form-select" data-auto-submit>
                <option value="">{{ __('Whole school') }}</option>
                @foreach ($classes as $id => $name)<option value="{{ $id }}" @selected($classId === $id)>{{ $name }}</option>@endforeach
            </select>
        @endif
        <label for="f-days" class="sr-only">{{ __('Period') }}</label>
        <select id="f-days" name="days" class="form-select" data-auto-submit>
            @foreach ([30 => __('Last 30 days'), 90 => __('Last 3 months'), 180 => __('Last 6 months')] as $d => $l)<option value="{{ $d }}" @selected($days === $d)>{{ $l }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-secondary">{{ __('Apply') }}</button></noscript>
        @if ($classId || $days !== 30)<a href="{{ route('admin.analytics') }}" class="btn btn-ghost">{{ __('Reset') }}</a>@endif
        <p class="basis-full text-xs text-muted">{{ __('The class and period apply to attendance, absences, grades and the at-risk list. Tiles and fees are always whole-school.') }}</p>
    </form>

    @php
        // Charts sit in pairs (attendance, fees, students and results); an odd one out spans the whole row.
        $shownCharts = array_keys(array_filter(compact('attendance', 'absences', 'fees', 'feeRate', 'enrollment', 'grades', 'admissions')));
        $wideChart = count($shownCharts) % 2 ? end($shownCharts) : null;
    @endphp
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @if ($attendance)
            <x-admin.chart class="{{ $wideChart === 'attendance' ? 'lg:col-span-2' : '' }}" :title="__('Attendance, last :days days', ['days' => $days])" :description="__('Share of marked students present or late, per school day (BS dates).')"
                format="pct" :empty="$attendance['values'] === [] ? __('No attendance taken in the last 30 days.') : false"
                :config="['type' => 'line', 'data' => ['labels' => $attendance['labels'], 'datasets' => [['label' => __('Attendance'), 'data' => $attendance['values'], 'borderColor' => 'var(--viz-series-1)', 'backgroundColor' => 'var(--viz-series-1)', 'borderWidth' => 2, 'pointRadius' => 3, 'pointHoverRadius' => 5, 'tension' => 0]]],
                    'options' => ['interaction' => ['mode' => 'index', 'intersect' => false], 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['suggestedMin' => 50, 'max' => 100]]]]"
                :table="['head' => [__('Date (BS)'), __('Attendance')], 'rows' => collect($attendance['dates'])->zip($attendance['values'])->map(fn ($r) => [$r[0], $r[1].'%'])->all()]" />
        @endif
        @if ($absences)
            <x-admin.chart class="{{ $wideChart === 'absences' ? 'lg:col-span-2' : '' }}" :title="__('Absences by section')" :description="__('Days marked absent in :month.', ['month' => $absences['month']])"
                :empty="$absences['labels'] === [] ? __('No absences this month.') : false"
                :config="$bar($absences['labels'], [$ds(__('Absences'), $absences['values'], 'var(--viz-series-2)')], ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'y' => ['grid' => ['display' => false]]]])"
                :table="['head' => [__('Section'), __('Absences')], 'rows' => collect($absences['labels'])->zip($absences['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif
        @if ($fees)
            <x-admin.chart class="{{ $wideChart === 'fees' ? 'lg:col-span-2' : '' }}" :title="__('Fees collected, last 12 months')" :description="__('Approved payments by BS month, in rupees.')" format="rs"
                :empty="array_sum($fees['values']) == 0 ? __('No fees collected in the last 12 months.') : false"
                :config="$bar($fees['labels'], [$ds(__('Collected'), $fees['values'], 'var(--viz-series-1)')])"
                :table="['head' => [__('Month'), __('Collected')], 'rows' => collect($fees['full'])->zip($fees['values'])->map(fn ($r) => [$r[0], __('Rs. :amount', ['amount' => number_format($r[1], 2)])])->all()]" />
        @endif
        @if ($feeRate)
            <x-admin.chart class="{{ $wideChart === 'feeRate' ? 'lg:col-span-2' : '' }}" :title="__('Fee collection rate by class')" :description="__('Share of this year\'s invoiced fees (with fines) that has been paid.')" format="pct"
                :empty="$feeRate['labels'] === [] ? __('No invoices generated this year.') : false"
                :config="$bar($feeRate['labels'], [$ds(__('Collected'), $feeRate['values'], 'var(--viz-series-1)')], ['scales' => ['y' => ['max' => 100]]])"
                :table="['head' => [__('Class'), __('Collected'), __('Paid'), __('Billed')], 'rows' => collect($feeRate['labels'])->map(fn ($c, $i) => [$c, $feeRate['values'][$i].'%', $feeRate['paid'][$i], $feeRate['billed'][$i]])->all()]" />
        @endif
        @if ($enrollment)
            <x-admin.chart class="{{ $wideChart === 'enrollment' ? 'lg:col-span-2' : '' }}" :title="__('Students by class')" :description="__('Active students in :year, by gender.', ['year' => $enrollment['year']])"
                :empty="$enrollment['labels'] === [] ? __('No students enrolled this year.') : false"
                :config="$bar($enrollment['labels'], array_values(array_filter([
                    $ds(__('Girls'), $enrollment['female'], 'var(--viz-series-1)'),
                    $ds(__('Boys'), $enrollment['male'], 'var(--viz-series-2)'),
                    array_sum($enrollment['other']) ? $ds(__('Other'), $enrollment['other'], 'var(--viz-series-3)') : null,
                ])), ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]])"
                :table="['head' => [__('Class'), __('Girls'), __('Boys'), __('Other')], 'rows' => collect($enrollment['labels'])->map(fn ($c, $i) => [$c, $enrollment['female'][$i], $enrollment['male'][$i], $enrollment['other'][$i]])->all()]" />
        @endif
        @if ($grades)
            <x-admin.chart class="{{ $wideChart === 'grades' ? 'lg:col-span-2' : '' }}" :title="__('Grades, :term', ['term' => $grades['term']])" :description="__('Overall grade of each student with complete marks (NEB letter grades).')"
                :empty="array_sum($grades['values']) === 0 ? __('No complete results yet.') : false"
                :config="$bar($grades['labels'], [$ds(__('Students'), $grades['values'], ['var(--viz-seq-7)', 'var(--viz-seq-6)', 'var(--viz-seq-5)', 'var(--viz-seq-4)', 'var(--viz-seq-3)', 'var(--viz-seq-2)', 'var(--viz-seq-1)', 'var(--viz-seq-8)'])])"
                :table="['head' => [__('Grade'), __('Students')], 'rows' => collect($grades['labels'])->zip($grades['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif
        @if ($admissions)
            <x-admin.chart class="{{ $wideChart === 'admissions' ? 'lg:col-span-2' : '' }}" :title="__('Admission inquiries')" :description="__('Inquiries received per month (website and app).')"
                :config="$bar($admissions['labels'], [$ds(__('Inquiries'), $admissions['values'], 'var(--viz-series-3)')])"
                :table="['head' => [__('Month'), __('Inquiries')], 'rows' => collect($admissions['labels'])->zip($admissions['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif
    </div>

    <section class="mt-8" aria-labelledby="h-at-risk">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-x-4 gap-y-1">
            <div class="min-w-0">
                <h2 id="h-at-risk" class="card-title">{{ __('Students who need attention') }}</h2>
                <p class="card-subtitle">{{ __('Attendance below 75% in the period (at least 5 days marked), or not graded in the latest published term.') }}</p>
            </div>
            <span class="text-sm text-muted tabular-nums">{{ trans_choice(':count student|:count students', count($atRisk), ['count' => count($atRisk)]) }}</span>
        </div>
        @if ($atRisk === [])
            <p class="card px-5 py-6 text-sm text-muted">{{ __('No students to flag.') }}</p>
        @else
            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Class') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Why') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($atRisk as $s)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.students.show', $s['id']) }}" class="font-medium text-ink hover:text-brand">{{ $s['name'] }}</a></td>
                        <td class="px-4 py-3 text-muted">{{ $s['class'] }}</td>
                        <td class="px-4 py-3"><span class="inline-flex flex-wrap gap-1">@foreach ($s['reasons'] as $r)<span class="badge badge-danger">{{ $r }}</span>@endforeach</span></td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </section>

    @if ($app)
        @php($pct = $app['guardians'] ? round($app['with_pin'] / $app['guardians'] * 100) : 0)
        <section class="mt-8" aria-labelledby="h-app-use">
            <div class="mb-3">
                <h2 id="h-app-use" class="card-title">{{ __('Mobile app use') }}</h2>
                <p class="card-subtitle">{{ __("Parents give app access from a student's page, or in bulk with Import guardians.") }}</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="card kpi">
                    <p class="kpi-label">{{ __('Parents with app access') }}</p>
                    <p class="kpi-value">{{ $app['with_pin'] }} <span class="text-sm font-normal tracking-normal text-muted">{{ __('of :total', ['total' => $app['guardians']]) }}</span></p>
                    <div class="mt-auto h-2 overflow-hidden rounded-full bg-surface" role="img" aria-label="{{ __(':pct% of parents have app access', ['pct' => $pct]) }}"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--viz-series-1)"></div></div>
                </div>
                <div class="card kpi">
                    <p class="kpi-label">{{ __('Parents active in the last 30 days') }}</p>
                    <p class="kpi-value">{{ $app['active_30d'] }}</p>
                </div>
                <div class="card kpi">
                    <p class="kpi-label">{{ __('Students with their own login') }}</p>
                    <p class="kpi-value">{{ $app['students_with_pin'] }}</p>
                </div>
            </div>
        </section>
    @endif
@endsection
