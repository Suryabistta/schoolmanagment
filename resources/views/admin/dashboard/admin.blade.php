{{--
    School admin's dashboard (DashboardController): greeting, setup progress until it is done, four headline
    figures, attendance and fee charts, what needs attention, quick actions, recent activity and the website.
    A new school with no students yet sees the setup steps and dashed placeholders instead of zeros.
--}}
@use('App\Services\Fees\Money')
@php
    ['students' => $students, 'attendance' => $attendance, 'fees' => $fees, 'dues' => $dues] = $figures;
    $fresh = $students !== null && $students['active'] === 0;
    $brandHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($site['color_primary'] ?? '')) ? $site['color_primary'] : '#15365B';
    $waiting = collect($attention)->sum('count');
    $canAnalytics = auth()->user()->can('view-analytics');

    $summary = [];
    if ($fresh) {
        $summary[] = ['icon' => 'sparkles', 'text' => __('Let us get your school ready')];
    }
    if ($attendance && ! $fresh) {
        if ($attendance['holiday']) {
            $summary[] = ['icon' => 'sun', 'text' => __('No school today: :holiday', ['holiday' => $attendance['holiday']])];
        } elseif ($attendance['marked'] > 0) {
            $summary[] = ['icon' => 'user-group', 'text' => __(':present of :marked students present', ['present' => number_format($attendance['present']), 'marked' => number_format($attendance['marked'])])];
        }
        $left = $attendance['sections'] - $attendance['sectionsMarked'];
        if (! $attendance['holiday'] && $attendance['sections'] > 0) {
            $summary[] = $left > 0
                ? ['icon' => 'clipboard-document-list', 'text' => trans_choice(':count register still to take|:count registers still to take', $left)]
                : ['icon' => 'check-circle', 'text' => __('Every register taken')];
        }
    }
    if ($fees && ! $fresh) {
        $summary[] = ['icon' => 'banknotes', 'text' => __(':amount collected today', ['amount' => Money::whole($fees['today'])])];
    }
    if ($waiting > 0) {
        $summary[] = ['icon' => 'bell-alert', 'text' => trans_choice(':count item needs attention|:count items need attention', $waiting)];
    }

    $tiles = collect([$students, $attendance, $fees, $dues])->filter()->count();
    $tileColumns = [1 => 'xl:grid-cols-1', 2 => 'xl:grid-cols-2', 3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4'][max(1, $tiles)];
@endphp

@include('admin.dashboard.greeting', ['summary' => $summary])

{{-- A new school: the setup steps are the page, so they come first (open); otherwise a compact card until done. --}}
@if ($checklist)
    @include('admin.dashboard.checklist', ['steps' => $checklist, 'expanded' => $fresh])
@endif

@if ($tiles > 0)
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $tileColumns }}" aria-label="{{ __('School at a glance') }}">
        @if ($students)
            <x-admin.kpi :label="__('Active students')" :value="$fresh ? null : number_format($students['active'])" icon="academic-cap" :href="route('admin.students.index')" :ghost="$fresh">
                @if ($fresh)
                    <p>{{ __('Admit your first student to see this.') }}</p>
                @elseif ($students['admittedThisYear'] !== null)
                    <p><span class="font-semibold text-emerald-700">+{{ number_format($students['admittedThisYear']) }}</span> {{ __('admitted in :year', ['year' => $students['year']]) }}</p>
                @endif
                @unless ($fresh)
                    <x-slot:trend>
                        @php $known = max(1, $students['girls'] + $students['boys']); @endphp
                        <div class="flex h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <span class="bg-brand" style="width: {{ round($students['girls'] / $known * 100, 1) }}%"></span>
                            <span class="bg-gold" style="width: {{ round($students['boys'] / $known * 100, 1) }}%"></span>
                        </div>
                        <p class="mt-2 flex gap-4 text-xs text-muted">
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-brand" aria-hidden="true"></span>{{ trans_choice(':count girl|:count girls', $students['girls'], ['count' => number_format($students['girls'])]) }}</span>
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-gold" aria-hidden="true"></span>{{ trans_choice(':count boy|:count boys', $students['boys'], ['count' => number_format($students['boys'])]) }}</span>
                        </p>
                    </x-slot:trend>
                @endunless
            </x-admin.kpi>
        @endif

        @if ($attendance)
            @php
                $attendanceValue = match (true) {
                    $fresh => null,
                    $attendance['holiday'] !== null => __('Holiday'),
                    $attendance['percent'] !== null => $attendance['percent'].'%',
                    default => __('Not taken yet'),
                };
            @endphp
            <x-admin.kpi :label="__('Attendance today')" :value="$attendanceValue" icon="calendar-days" :href="route('admin.attendance.index')" :ghost="$fresh">
                @if ($fresh)
                    <p>{{ __('Starts with the first register a teacher takes.') }}</p>
                @elseif ($attendance['holiday'])
                    <p>{{ $attendance['holiday'] }}</p>
                @else
                    @if ($attendance['marked'] > 0)
                        <p>{{ __(':present of :marked students present', ['present' => number_format($attendance['present']), 'marked' => number_format($attendance['marked'])]) }}</p>
                    @endif
                    @if ($attendance['sections'] > 0)
                        <p>
                            @if ($attendance['sectionsMarked'] >= $attendance['sections'])
                                {{ trans_choice('The :count section is marked|All :count sections marked', $attendance['sections']) }}
                            @else
                                <span class="font-medium text-amber-700">{{ __(':left of :total sections still to mark', ['left' => $attendance['sections'] - $attendance['sectionsMarked'], 'total' => $attendance['sections']]) }}</span>
                            @endif
                        </p>
                    @endif
                @endif
                @if (! $fresh && count($attendance['trend']) >= 2)
                    <x-slot:trend>
                        <div class="flex items-end justify-between gap-3">
                            <x-admin.sparkline :values="$attendance['trend']" :label="__('Attendance over the last school days')" class="h-9 max-w-40" />
                            @if ($attendance['change'] !== null)
                                <span @class(['inline-flex shrink-0 items-center gap-0.5 text-xs font-medium tabular-nums', 'text-emerald-700' => $attendance['change'] >= 0, 'text-red-700' => $attendance['change'] < 0])
                                      title="{{ __('Compared with the previous school day') }}">
                                    <x-dynamic-component :component="$attendance['change'] >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down'" class="size-4" aria-hidden="true" />
                                    {{ ($attendance['change'] > 0 ? '+' : '').$attendance['change'] }}<span class="sr-only"> {{ __('points compared with the previous school day') }}</span>
                                </span>
                            @endif
                        </div>
                    </x-slot:trend>
                @endif
            </x-admin.kpi>
        @endif

        @if ($fees)
            <x-admin.kpi :label="__('Fees collected today')" :value="$fresh ? null : Money::whole($fees['today'])" icon="banknotes" :href="route('admin.fees.receipts.index')" :ghost="$fresh">
                @if ($fresh)
                    <p>{{ __('Shows the day\'s takings once fees are collected.') }}</p>
                @else
                    <p>{{ trans_choice(':count receipt today|:count receipts today', $fees['receipts'], ['count' => number_format($fees['receipts'])]) }}</p>
                    <p>{{ __(':amount in :month', ['amount' => Money::whole($fees['month']), 'month' => $fees['monthLabel']]) }}</p>
                    <x-slot:trend>
                        <x-admin.sparkline type="bar" :values="$fees['trend']" :label="__('Fees collected per day, last two weeks')" class="h-9" />
                    </x-slot:trend>
                @endif
            </x-admin.kpi>
        @endif

        @if ($dues)
            <x-admin.kpi :label="__('Outstanding dues')" :value="$fresh ? null : Money::whole($dues['outstanding'])" icon="scale" :href="route('admin.fees.reports.dues')" :ghost="$fresh">
                @if ($fresh)
                    <p>{{ __('Appears once fee invoices are generated.') }}</p>
                @else
                    <p>{{ trans_choice(':count student owes|:count students owe', $dues['studentsOwing'], ['count' => number_format($dues['studentsOwing'])]) }}</p>
                    @if ($dues['overdue'] > 0)
                        <p class="font-medium text-red-700">{{ __(':amount past the due date', ['amount' => Money::whole($dues['overdue'])]) }}</p>
                    @endif
                    @if ($dues['collectedPercent'] !== null)
                        <x-slot:trend>
                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $dues['collectedPercent'] }}"
                                 aria-label="{{ __('Share of this year\'s fees collected') }}">
                                <div class="h-full rounded-full bg-emerald-600" style="width: {{ min(100, $dues['collectedPercent']) }}%"></div>
                            </div>
                            <p class="mt-2 text-xs text-muted">{{ __(':percent% of this year\'s fees collected', ['percent' => $dues['collectedPercent']]) }}</p>
                        </x-slot:trend>
                    @endif
                @endif
            </x-admin.kpi>
        @endif
    </section>
@endif

@if (! $fresh && ($attendanceTrend || $feeTrend))
    <section class="mb-6 grid grid-cols-1 gap-6 {{ $attendanceTrend && $feeTrend ? 'xl:grid-cols-2' : '' }}" aria-label="{{ __('Trends') }}">
        @if ($attendanceTrend)
            @php $values = $attendanceTrend['values']; @endphp
            <x-admin.chart :title="__('Attendance, last :count school days', ['count' => \App\Services\Dashboard\SchoolOverview::ATTENDANCE_DAYS])"
                :description="__('Students present or late, as a share of those marked.')" format="pct" height="h-56" :tools="false"
                :figure="$values ? __('Average :percent%', ['percent' => round(array_sum($values) / count($values), 1)]) : null"
                :link="$feeTrend || ! $canAnalytics ? route('admin.attendance.register') : route('admin.analytics')"
                :link-label="$feeTrend || ! $canAnalytics ? __('Monthly register') : __('See all analytics')"
                :empty="$values === [] ? __('No registers taken yet. This fills in as teachers take attendance.') : false"
                :config="['type' => 'line', 'data' => ['labels' => $attendanceTrend['labels'], 'datasets' => [['label' => __('Attendance'), 'data' => $values,
                        'borderColor' => 'var(--viz-brand)', 'backgroundColor' => $brandHex.'1a', 'fill' => true, 'borderWidth' => 2, 'pointRadius' => 2.5, 'pointHoverRadius' => 5,
                        'pointBackgroundColor' => 'var(--viz-brand)', 'tension' => 0.3]]],
                    'options' => ['interaction' => ['mode' => 'index', 'intersect' => false], 'plugins' => ['legend' => ['display' => false]],
                        'scales' => ['x' => ['grid' => ['display' => false], 'ticks' => ['maxRotation' => 0, 'autoSkipPadding' => 12]], 'y' => ['suggestedMin' => $values ? max(0, floor(min($values) / 10) * 10 - 10) : 50, 'max' => 100, 'border' => ['display' => false], 'ticks' => ['maxTicksLimit' => 5]]]]]"
                :table="['head' => [__('Date (BS)'), __('Attendance')], 'rows' => collect($attendanceTrend['dates'])->zip($values)->map(fn ($r) => [$r[0], $r[1].'%'])->all()]" />
        @endif

        @if ($feeTrend)
            <x-admin.chart :title="__('Fee collection, last :count days', ['count' => \App\Services\Dashboard\SchoolOverview::FEE_DAYS])"
                :description="__('Approved payments per day, in rupees.')" format="rs" height="h-56" :tools="false"
                :figure="Money::whole($feeTrend['total'])"
                :link="$canAnalytics ? route('admin.analytics') : route('admin.fees.reports.collection')"
                :link-label="$canAnalytics ? __('See all analytics') : __('Collection report')"
                :empty="$feeTrend['total'] === 0 ? __('No fees collected in the last 30 days.') : false"
                :config="['type' => 'bar', 'data' => ['labels' => $feeTrend['labels'], 'datasets' => [['label' => __('Collected'), 'data' => $feeTrend['values'],
                        'backgroundColor' => 'var(--viz-brand)', 'borderRadius' => 3, 'borderSkipped' => 'start', 'maxBarThickness' => 18]]],
                    'options' => ['plugins' => ['legend' => ['display' => false]],
                        'scales' => ['x' => ['grid' => ['display' => false], 'ticks' => ['maxRotation' => 0, 'autoSkipPadding' => 12]], 'y' => ['beginAtZero' => true, 'border' => ['display' => false], 'ticks' => ['maxTicksLimit' => 5]]]]]"
                :table="['head' => [__('Date'), __('Collected')], 'rows' => collect($feeTrend['dates'])->zip($feeTrend['values'])->map(fn ($r) => [$r[0], __('Rs. :amount', ['amount' => number_format($r[1], 2)])])->all()]" />
        @endif
    </section>
@endif

<div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
    <div class="xl:col-span-5">@include('admin.dashboard.attention')</div>
    <div class="xl:col-span-7">@include('admin.dashboard.actions')</div>
</div>

@if ($activity->isNotEmpty() || $website)
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        @if ($activity->isNotEmpty())
            <div @class(['xl:col-span-7' => $website, 'xl:col-span-12' => ! $website])>@include('admin.dashboard.activity')</div>
        @endif
        @if ($website)
            <div @class(['xl:col-span-5' => $activity->isNotEmpty(), 'xl:col-span-12' => $activity->isEmpty()])>@include('admin.dashboard.website', ['compact' => true])</div>
        @endif
    </div>
@endif
