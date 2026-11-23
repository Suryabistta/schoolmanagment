@extends('layouts.admin')

@section('title', 'Analytics')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Analytics']]" />@endsection

@php
    $bar = fn (array $labels, array $datasets, array $extra = []) => ['type' => 'bar', 'data' => ['labels' => $labels, 'datasets' => $datasets],
        'options' => array_replace_recursive(['plugins' => ['legend' => ['display' => count($datasets) > 1, 'position' => 'bottom']], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]], $extra)];
    $ds = fn (string $label, array $data, string|array $color, array $extra = []) => ['label' => $label, 'data' => $data, 'backgroundColor' => $color, 'borderColor' => $color, 'borderRadius' => 4, 'borderSkipped' => 'start', 'maxBarThickness' => 36, ...$extra];
@endphp

@section('content')
    <x-admin.page-header title="Analytics" description="How the school is doing: attendance, fees, enrollment, results, admissions and app use. Updated every 10 minutes." />

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3" aria-label="Filters">
        @if ($classes)
            <div><label for="f-class" class="form-label">Class</label>
                <select id="f-class" name="class" class="form-input" onchange="this.form.submit()">
                    <option value="">Whole school</option>
                    @foreach ($classes as $id => $name)<option value="{{ $id }}" @selected($classId === $id)>{{ $name }}</option>@endforeach
                </select></div>
        @endif
        <div><label for="f-days" class="form-label">Period</label>
            <select id="f-days" name="days" class="form-input" onchange="this.form.submit()">
                @foreach ([30 => 'Last 30 days', 90 => 'Last 3 months', 180 => 'Last 6 months'] as $d => $l)<option value="{{ $d }}" @selected($days === $d)>{{ $l }}</option>@endforeach
            </select></div>
        <noscript><button class="btn btn-secondary">Apply</button></noscript>
        @if ($classId || $days !== 30)<a href="{{ route('admin.analytics') }}" class="pb-2 text-sm text-link hover:underline">Reset</a>@endif
    </form>
    <p class="-mt-3 mb-4 text-xs text-muted">The class and period apply to attendance, absences, grades and the at-risk list. Tiles and fees are always whole-school.</p>

    @include('admin.partials.kpis', ['kpis' => $kpis])

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @if ($attendance)
            <x-admin.chart :title="'Attendance, last '.$days.' days'" description="Share of marked students present or late, per school day (BS dates)."
                format="pct" :empty="$attendance['values'] === [] ? 'No attendance taken in the last 30 days.' : false"
                :config="['type' => 'line', 'data' => ['labels' => $attendance['labels'], 'datasets' => [['label' => 'Attendance', 'data' => $attendance['values'], 'borderColor' => 'var(--viz-series-1)', 'backgroundColor' => 'var(--viz-series-1)', 'borderWidth' => 2, 'pointRadius' => 3, 'pointHoverRadius' => 5, 'tension' => 0]]],
                    'options' => ['interaction' => ['mode' => 'index', 'intersect' => false], 'plugins' => ['legend' => ['display' => false]], 'scales' => ['x' => ['grid' => ['display' => false]], 'y' => ['suggestedMin' => 50, 'max' => 100]]]]"
                :table="['head' => ['Date (BS)', 'Attendance'], 'rows' => collect($attendance['dates'])->zip($attendance['values'])->map(fn ($r) => [$r[0], $r[1].'%'])->all()]" />
        @endif

        @if ($fees)
            <x-admin.chart title="Fees collected, last 12 months" description="Approved payments by BS month, in rupees." format="rs"
                :empty="array_sum($fees['values']) == 0 ? 'No fees collected in the last 12 months.' : false"
                :config="$bar($fees['labels'], [$ds('Collected', $fees['values'], 'var(--viz-series-1)')])"
                :table="['head' => ['Month', 'Collected'], 'rows' => collect($fees['full'])->zip($fees['values'])->map(fn ($r) => [$r[0], 'Rs. '.number_format($r[1], 2)])->all()]" />
        @endif

        @if ($feeRate)
            <x-admin.chart title="Fee collection rate by class" description="Share of this year's invoiced fees (with fines) that has been paid." format="pct"
                :empty="$feeRate['labels'] === [] ? 'No invoices generated this year.' : false"
                :config="$bar($feeRate['labels'], [$ds('Collected', $feeRate['values'], 'var(--viz-series-1)')], ['scales' => ['y' => ['max' => 100]]])"
                :table="['head' => ['Class', 'Collected', 'Paid', 'Billed'], 'rows' => collect($feeRate['labels'])->map(fn ($c, $i) => [$c, $feeRate['values'][$i].'%', $feeRate['paid'][$i], $feeRate['billed'][$i]])->all()]" />
        @endif

        @if ($enrollment)
            <x-admin.chart title="Students by class" description="Active students in {{ $enrollment['year'] }}, by gender."
                :empty="$enrollment['labels'] === [] ? 'No students enrolled this year.' : false"
                :config="$bar($enrollment['labels'], array_values(array_filter([
                    $ds('Girls', $enrollment['female'], 'var(--viz-series-1)'),
                    $ds('Boys', $enrollment['male'], 'var(--viz-series-2)'),
                    array_sum($enrollment['other']) ? $ds('Other', $enrollment['other'], 'var(--viz-series-3)') : null,
                ])), ['scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true]]])"
                :table="['head' => ['Class', 'Girls', 'Boys', 'Other'], 'rows' => collect($enrollment['labels'])->map(fn ($c, $i) => [$c, $enrollment['female'][$i], $enrollment['male'][$i], $enrollment['other'][$i]])->all()]" />
        @endif

        @if ($absences)
            <x-admin.chart title="Absences by section" description="Days marked absent in {{ $absences['month'] }}."
                :empty="$absences['labels'] === [] ? 'No absences this month.' : false"
                :config="$bar($absences['labels'], [$ds('Absences', $absences['values'], 'var(--viz-series-2)')], ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'y' => ['grid' => ['display' => false]]]])"
                :table="['head' => ['Section', 'Absences'], 'rows' => collect($absences['labels'])->zip($absences['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif

        @if ($grades)
            <x-admin.chart title="Grades, {{ $grades['term'] }}" description="Overall grade of each student with complete marks (NEB letter grades)."
                :empty="array_sum($grades['values']) === 0 ? 'No complete results yet.' : false"
                :config="$bar($grades['labels'], [$ds('Students', $grades['values'], ['var(--viz-seq-7)', 'var(--viz-seq-6)', 'var(--viz-seq-5)', 'var(--viz-seq-4)', 'var(--viz-seq-3)', 'var(--viz-seq-2)', 'var(--viz-seq-1)', 'var(--viz-seq-8)'])])"
                :table="['head' => ['Grade', 'Students'], 'rows' => collect($grades['labels'])->zip($grades['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif

        @if ($admissions)
            <x-admin.chart title="Admission inquiries" description="Inquiries received per month (website and app)."
                :config="$bar($admissions['labels'], [$ds('Inquiries', $admissions['values'], 'var(--viz-series-3)')])"
                :table="['head' => ['Month', 'Inquiries'], 'rows' => collect($admissions['labels'])->zip($admissions['values'])->map(fn ($r) => [$r[0], $r[1]])->all()]" />
        @endif
    </div>

    <section class="panel mt-6 p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="font-semibold text-ink">Students who need attention</h2>
                <p class="mt-0.5 text-xs text-muted">Attendance below 75% in the period (at least 5 days marked), or not graded in the latest published term.</p>
            </div>
            <span class="text-sm tabular-nums text-muted">{{ count($atRisk) }} {{ Str::plural('student', count($atRisk)) }}</span>
        </div>
        @if ($atRisk === [])
            <p class="mt-4 text-sm text-muted">No students to flag. 🎉</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[32rem] text-left text-sm">
                    <thead class="text-xs text-muted"><tr><th class="py-2 pr-4 font-medium">Student</th><th class="py-2 pr-4 font-medium">Class</th><th class="py-2 pr-4 font-medium">Why</th></tr></thead>
                    <tbody>
                        @foreach ($atRisk as $s)
                            <tr class="border-t border-line">
                                <td class="py-2 pr-4"><a href="{{ route('admin.students.show', $s['id']) }}" class="font-medium text-link hover:underline">{{ $s['name'] }}</a></td>
                                <td class="py-2 pr-4 text-muted">{{ $s['class'] }}</td>
                                <td class="py-2 pr-4">@foreach ($s['reasons'] as $r)<span class="mr-1 inline-flex rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800">{{ $r }}</span>@endforeach</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($app)
        <section class="panel mt-6 p-5">
            <h2 class="font-semibold text-ink">Mobile app use</h2>
            <p class="mt-0.5 text-xs text-muted">Parents give app access from a student's page, or in bulk with Import guardians.</p>
            @php($pct = $app['guardians'] ? round($app['with_pin'] / $app['guardians'] * 100) : 0)
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-muted">Parents with app access</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $app['with_pin'] }} <span class="text-sm font-normal text-muted">of {{ $app['guardians'] }}</span></p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface" role="img" aria-label="{{ $pct }}% of parents have app access"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--viz-series-1)"></div></div>
                </div>
                <div><p class="text-xs text-muted">Parents active in the last 30 days</p><p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $app['active_30d'] }}</p></div>
                <div><p class="text-xs text-muted">Students with their own login</p><p class="mt-1 text-2xl font-semibold tabular-nums text-ink">{{ $app['students_with_pin'] }}</p></div>
            </div>
        </section>
    @endif
@endsection
