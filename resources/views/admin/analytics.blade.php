@extends('layouts.admin')

@section('title', __('Analytics'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Analytics')]]" />@endsection

@php
    $bar = fn (array $labels, array $datasets, array $extra = []) => ['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => $datasets],
        'options' => array_replace_recursive(['plugins' => ['legend' => ['display' => count($datasets) > 1, 'position' => 'bottom']], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]], $extra)];
    $ds = fn (string $label, array $data, string|array $color, array $extra = []) => ['label' => $label, 'data' => $data, 'backgroundColor' => $color, 'borderColor' => $color, 'borderRadius' => 4, 'borderSkipped' => 'start', 'maxBarThickness' => 36, ...$extra];
@endphp

@section('content')
    <x-admin.page-header :title="__('Analytics')" :description="__('How the school is doing: attendance, fees, enrollment, results, admissions and app use. Updated every 10 minutes.')" />

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3" aria-label="{{ __('Filters') }}">
        @if ($classes)
            <div><label for="f-class" class="form-label">{{ __('Class') }}</label>
                <select id="f-class" name="class" class="form-input" onchange="this.form.submit()">
                    <option value="">{{ __('Whole school') }}</option>
                    @foreach ($classes as $id => $name)<option value="{{ $id }}" @selected($classId === $id)>{{ $name }}</option>@endforeach
                </select></div>
        @endif
        <div><label for="f-days" class="form-label">{{ __('Period') }}</label>
            <select id="f-days" name="days" class="form-input" onchange="this.form.submit()">
                @foreach ([30 => __('Last 30 days'), 90 => __('Last 3 months'), 180 => __('Last 6 months')] as $d => $l)<option value="{{ $d }}" @selected($days === $d)>{{ $l }}</option>@endforeach
            </select></div>
        <noscript><button class="btn btn-secondary">{{ __('Apply') }}</button></noscript>
        @if ($classId || $days !== 30)<a href="{{ route('admin.analytics') }}" class="pb-2 text-sm text-link hover:underline">{{ __('Reset') }}</a>@endif
    </form>
    <p class="-mt-3 mb-4 text-xs text-muted">{{ __('The class and period apply to attendance, absences, grades and the at-risk list. Tiles and fees are always whole-school.') }}</p>

    @include('admin.partials.kpis', ['kpis' => $kpis])

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @if ($attendance)
            <x-admin.chart :title="__('Attendance, last :days days', ['days' => $days])" :description="__('Share of marked students present or late, per school day (BS dates).')"
                format="pct" :empty="$attendance['values'] === [] ? __('No attendance taken in the last 30 days.') : false"
                :config="['type' => 'line', 'data' => ['labels' => $attendance['labels'], 'datasets' => [['label' => __('Attendance'), 'data' => $attendance['values'], 'borderColor' => 'var(--viz-series-1)', 'backgroundColor' => 'var(--viz-series-1)', 'borderWidth' => 2, 'pointRadius' => 3, 'pointHoverRadius' => 5, 'tension' => 0]]],
                    'options' => ['interaction' => ['mode' => 'index', 'intersect' => false], 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['suggestedMin' => 50, 'max' => 100]]]]"
                :table="['head' => [__('Date (BS)'), __('Attendance')], 'rows' => collect($attendance['dates'])->zip($attendance['values'])->map(fn ($r) => [$r[0], $r[1].'%'])->all()]" />
        @endif

        @if ($fees)
            <x-admin.chart :title="__('Fees collected, last 12 months')" :description="__('Approved payments by BS month, in rupees.')" format="rs"
                :empty="array_sum($fees['values']) == 0 ? __('No fees collected in the last 12 months.') : false"
                :config="$bar($fees['labels'], [$ds(__('Collected'), $fees['values'], 'var(--viz-series-1)')])"
                :table="['head' => [__('Month'), __('Collected')], 'rows' => collect($fees['full'])->zip($fees['values'])->map(fn ($r) => [$r[0], __('Rs. :amount', ['amount' => number_format($r[1], 2)])])->all()]" />
        @endif

        @if ($feeRate)
            <x-admin.chart :title="__('Fee collection rate by class')" :description="__('Share of this year\'s invoiced fees (with fines) that has been paid.')" format="pct"
                :empty="$feeRate['labels'] === [] ? __('No invoices generated this year.') : false"
                :config="$bar($feeRate['labels'], [$ds(__('Collected'), $feeRate['values'], 'var(--viz-series-1)')], ['scales' => ['y' => ['max' => 100]]])"
                :table="['head' => [__('Class'), __('Collected'), __('Paid'), __('Billed')], 'rows' => collect($feeRate['labels'])->map(fn ($c, $i) => [$c, $feeRate['values'][$i].'%', $feeRate['paid'][$i], $feeRate['billed'][$i]])->all()]" />
        @endif

        @if ($enrollment)
            <x-admin.chart :title="__('Students by class')" :description="__('Active students in :year, by gender.', ['year' => $enrollment['year']])"
                :empty="$enrollment['labels'] === [] ? __('No students enrolled this year.') : false"
                :config="$bar($enrollment['labels'], array_values(array_filter([
                    $ds(__('Girls'), $enrollment['female'], 'var(--viz-series-1)'),
                    $ds(__('Boys'), $enrollment['male'], 'var(--viz-series-2)'),
                    array_sum($enrollment['other']) ? $ds(__('Other'), $enrollment['other'], 'var(--viz-series-3)') : null,
                ])), ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]])"
                :table="['head' => [__('Class'), __('Girls'), __('Boys'), __('Other')], 'rows' => collect($enrollment['labels'])->map(fn ($c, $i) => [$c, $enrollment['female'][$i], $enrollment['male'][$i], $enrollment['other'][$i]])->all()]" />
        @endif

        @if ($absences)
            <x-admin.chart :title="__('Absences by section')" :description="__('Days marked absent in :month.', ['month' => $absences['month']])"
                :empty="$absences['labels'] === [] ? __('No absences this month.') : false"
                :config="$bar($absences['labels'], [$ds(__('Absences'), $absences['values'], 'var(--viz-series-2)')], ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'y' => ['grid' => ['display' => false]]]])"
                :table="['head' => [__('Section'), __('Absences')], 'rows' => collect($absences['labels'])->zip($absences['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif

        @if ($grades)
            <x-admin.chart :title="__('Grades, :term', ['term' => $grades['term']])" :description="__('Overall grade of each student with complete marks (NEB letter grades).')"
                :empty="array_sum($grades['values']) === 0 ? __('No complete results yet.') : false"
                :config="$bar($grades['labels'], [$ds(__('Students'), $grades['values'], ['var(--viz-seq-7)', 'var(--viz-seq-6)', 'var(--viz-seq-5)', 'var(--viz-seq-4)', 'var(--viz-seq-3)', 'var(--viz-seq-2)', 'var(--viz-seq-1)', 'var(--viz-seq-8)'])])"
                :table="['head' => [__('Grade'), __('Students')], 'rows' => collect($grades['labels'])->zip($grades['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif

        @if ($admissions)
            <x-admin.chart :title="__('Admission inquiries')" :description="__('Inquiries received per month (website and app).')"
                :config="$bar($admissions['labels'], [$ds(__('Inquiries'), $admissions['values'], 'var(--viz-series-3)')])"
                :table="['head' => [__('Month'), __('Inquiries')], 'rows' => collect($admissions['labels'])->zip($admissions['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif
    </div>

    <section class="panel mt-6 p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="font-semibold text-ink">{{ __('Students who need attention') }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ __('Attendance below 75% in the period (at least 5 days marked), or not graded in the latest published term.') }}</p>
            </div>
            <span class="text-sm tabular-nums text-muted">{{ trans_choice(':count student|:count students', count($atRisk), ['count' => count($atRisk)]) }}</span>
        </div>
        @if ($atRisk === [])
            <p class="mt-4 text-sm text-muted">{{ __('No students to flag.') }} 🎉</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[32rem] text-left text-sm">
                    <thead class="text-xs text-muted"><tr><th class="py-2 pr-4 font-medium">{{ __('Student') }}</th><th class="py-2 pr-4 font-medium">{{ __('Class') }}</th><th class="py-2 pr-4 font-medium">{{ __('Why') }}</th></tr></thead>
                    <tbody>
                        @foreach ($atRisk as $s)
                            <tr class="border-t border-line">
                                <td class="py-2 pr-4"><a href="{{ route('admin.students.show', $s['id']) }}" class="font-medium text-link hover:underline">{{ $s['name'] }}</a></td>
                                <td class="py-2 pr-4 text-muted">{{ $s['class'] }}</td>
                                <td class="py-2 pr-4">@foreach ($s['reasons'] as $r)<span class="badge mr-1 bg-red-50 text-red-800">{{ $r }}</span>@endforeach</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($app)
        <section class="panel mt-6 p-5">
            <h2 class="font-semibold text-ink">{{ __('Mobile app use') }}</h2>
            <p class="mt-0.5 text-xs text-muted">{{ __("Parents give app access from a student's page, or in bulk with Import guardians.") }}</p>
            @php($pct = $app['guardians'] ? round($app['with_pin'] / $app['guardians'] * 100) : 0)
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-muted">{{ __('Parents with app access') }}</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $app['with_pin'] }} <span class="text-sm font-normal text-muted">{{ __('of :total', ['total' => $app['guardians']]) }}</span></p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface" role="img" aria-label="{{ __(':pct% of parents have app access', ['pct' => $pct]) }}"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--viz-series-1)"></div></div>
                </div>
                <div><p class="text-xs text-muted">{{ __('Parents active in the last 30 days') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $app['active_30d'] }}</p></div>
                <div><p class="text-xs text-muted">{{ __('Students with their own login') }}</p><p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $app['students_with_pin'] }}</p></div>
            </div>
        </section>
    @endif
@endsection
