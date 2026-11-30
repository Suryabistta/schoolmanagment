{{--
    A teacher's dashboard (RoleDashboard::teacher): greeting, four figures for the day, today's classes as a
    timeline, registers and marks to do, homework falling due, what else is waiting and quick actions.
    A null block means its module is off or the teacher may not use it.
--}}
@php
    $day = $teacher;
    $periods = $day['timetable'];
    $current = $periods?->firstWhere('id', $day['currentPeriod']);
    $nowTime = now()->format('H:i');
    $isNow = $current && substr((string) $current->starts_at, 0, 5) <= $nowTime;
    $periodTitle = fn ($slot) => $slot->subject?->name ?? __('Period :number', ['number' => $slot->period_number]);
    $registers = $day['attendance'];
    $marks = $day['marks'];
    $homework = $day['homework'];
    $others = collect($attention)->reject(fn ($item) => $item['key'] === 'registers')->values()->all();

    $summary = [];
    if ($day['holiday']) {
        $summary[] = ['icon' => 'sun', 'text' => __('No school today: :holiday', ['holiday' => $day['holiday']])];
    }
    if ($periods !== null && ! $day['holiday']) {
        $summary[] = ['icon' => 'clock', 'text' => $periods->isEmpty() ? __('No classes in your timetable today') : trans_choice(':count class today|:count classes today', $periods->count())];
    }
    if ($registers !== null) {
        $summary[] = $registers->isEmpty()
            ? ['icon' => 'check-circle', 'text' => __('Registers done')]
            : ['icon' => 'clipboard-document-list', 'text' => trans_choice(':count register to take|:count registers to take', $registers->count())];
    }
    if ($marks && $marks->isNotEmpty()) {
        $summary[] = ['icon' => 'pencil-square', 'text' => trans_choice(':count mark sheet to finish|:count mark sheets to finish', $marks->count())];
    }
    if ($homework && $homework->isNotEmpty()) {
        $summary[] = ['icon' => 'book-open', 'text' => trans_choice(':count homework due soon|:count homework due soon', $homework->count())];
    }
    $tiles = collect([$periods, $registers ?? $day['holiday'], $marks, $homework])->reject(fn ($v) => $v === null)->count();
    $tileColumns = [1 => 'xl:grid-cols-1', 2 => 'xl:grid-cols-2', 3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4'][max(1, $tiles)];
    $dueLabel = fn ($date) => match (true) {
        $date->isToday() => __('Today'),
        $date->isTomorrow() => __('Tomorrow'),
        default => \App\Support\NepaliDate::bs($date, 'j F') ?? $date->format('j M'),
    };
@endphp

@include('admin.dashboard.greeting', ['summary' => $summary])

@if ($tiles > 0)
    <section class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $tileColumns }}" aria-label="{{ __('Your day at a glance') }}">
        @if ($periods !== null)
            <x-admin.kpi :label="__('Classes today')" :value="$periods->count()" icon="clock" :href="route('admin.timetable.teacher')">
                @if ($current)
                    <p>
                        <span class="font-medium text-ink">{{ $isNow ? __('Now:') : __('Next:') }}</span>
                        {{ $periodTitle($current) }}{{ $current->section ? ', '.$current->section->label() : '' }}
                        @unless ($isNow) {{ __('at :time', ['time' => substr((string) $current->starts_at, 0, 5)]) }} @endunless
                    </p>
                @elseif ($periods->isNotEmpty())
                    <p>{{ __('Your classes are over for today.') }}</p>
                @else
                    <p>{{ __('No periods in your timetable today.') }}</p>
                @endif
            </x-admin.kpi>
        @endif
        @if ($registers !== null || $day['holiday'])
            <x-admin.kpi :label="__('Registers to take')" :value="$day['holiday'] ? __('Holiday') : $registers->count()" icon="clipboard-document-check" :href="route('admin.attendance.index')">
                @if ($day['holiday'])
                    <p>{{ $day['holiday'] }}</p>
                @elseif ($registers->isEmpty())
                    <p class="font-medium text-emerald-700">{{ __('All done for today') }}</p>
                @else
                    <p>{{ $registers->pluck('label')->take(3)->join(', ') }}</p>
                @endif
            </x-admin.kpi>
        @endif
        @if ($marks !== null)
            <x-admin.kpi :label="__('Marks to enter')" :value="$marks->count()" icon="pencil-square" :href="route('admin.exams.marks.edit')">
                <p>{{ $marks->isEmpty() ? __('Nothing pending') : trans_choice(':count student still without marks|:count students still without marks', $marks->sum(fn ($m) => $m['students'] - $m['entered'])) }}</p>
            </x-admin.kpi>
        @endif
        @if ($homework !== null)
            <x-admin.kpi :label="__('Homework due soon')" :value="$homework->count()" icon="book-open" :href="route('admin.homework.index')">
                @if ($homework->isNotEmpty())
                    <p>{{ __('Next: :title (:when)', ['title' => \Illuminate\Support\Str::limit($homework->first()->title, 26), 'when' => $dueLabel($homework->first()->due_on)]) }}</p>
                @else
                    <p>{{ __('Nothing due in the next :count days', ['count' => \App\Services\Dashboard\RoleDashboard::HOMEWORK_DAYS_AHEAD]) }}</p>
                @endif
            </x-admin.kpi>
        @endif
    </section>
@endif

{{-- Two columns from 1280 px: the day (classes, homework) on the left, what to do on the right. Phones show the to-do list first. --}}
<div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">
    <div @class(['flex flex-col gap-6', 'xl:col-span-7' => $periods !== null || $homework !== null, 'hidden' => $periods === null && $homework === null])>
        @if ($periods !== null)
            <section class="card" aria-labelledby="dash-periods">
                <div class="card-header">
                    <h2 id="dash-periods" class="card-title">{{ __('Your periods today') }}</h2>
                    <a href="{{ route('admin.timetable.teacher') }}" class="card-link">{{ __('Full week') }}</a>
                </div>
                @if ($periods->isEmpty())
                    <div class="flex flex-col items-center px-5 py-12 text-center">
                        <span class="empty-state-icon"><x-heroicon-o-clock class="size-6" aria-hidden="true" /></span>
                        <p class="mt-3 text-sm text-muted">{{ __('No periods in your timetable today.') }}</p>
                    </div>
                @else
                    <ol class="px-5 py-4">
                        @foreach ($periods as $slot)
                            @php
                                $state = match (true) {
                                    $current?->id === $slot->id => $isNow ? 'now' : 'next',
                                    substr((string) $slot->ends_at, 0, 5) <= $nowTime => 'done',
                                    default => 'later',
                                };
                            @endphp
                            <li class="grid grid-cols-[3.25rem_1.25rem_minmax(0,1fr)] gap-x-3">
                                <span @class(['pt-2.5 text-right text-sm tabular-nums', 'font-semibold text-ink' => in_array($state, ['now', 'next'], true), 'text-muted' => ! in_array($state, ['now', 'next'], true)])>
                                    {{ substr((string) $slot->starts_at, 0, 5) }}
                                </span>
                                <span class="relative flex justify-center" aria-hidden="true">
                                    @unless ($loop->count === 1)
                                        <span @class(['absolute w-px bg-line', 'top-4 bottom-0' => $loop->first, 'top-0 h-4' => $loop->last, 'inset-y-0' => ! $loop->first && ! $loop->last])></span>
                                    @endunless
                                    <span @class([
                                        'relative mt-3 size-2.5 rounded-full ring-4 ring-white',
                                        'bg-brand' => $state === 'now',
                                        'border-2 border-brand bg-white' => $state === 'next',
                                        'bg-slate-300' => $state === 'done',
                                        'border-2 border-slate-300 bg-white' => $state === 'later',
                                    ])></span>
                                </span>
                                <div @class(['mb-2 flex min-w-0 items-center justify-between gap-3 rounded-(--radius-control) px-3 py-2', 'bg-brand-50' => $state === 'now', 'opacity-60' => $state === 'done'])>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-ink">{{ $periodTitle($slot) }}</span>
                                        <span class="block truncate text-xs text-muted">{{ collect([$slot->formattedTimeRange(), $slot->section?->label(), $slot->room_no ? __('Room :room', ['room' => $slot->room_no]) : null])->filter()->join(', ') }}</span>
                                    </span>
                                    @if ($state === 'now')
                                        <span class="badge badge-brand shrink-0">{{ __('Now') }}</span>
                                    @elseif ($state === 'next')
                                        <span class="badge badge-neutral shrink-0">{{ __('Next') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif
        @if ($homework !== null)
            <section class="card" aria-labelledby="dash-homework">
                <div class="card-header">
                    <h2 id="dash-homework" class="card-title">{{ __('Homework due soon') }}</h2>
                    <a href="{{ route('admin.homework.index') }}" class="card-link">{{ __('All homework') }}</a>
                </div>
                @if ($homework->isEmpty())
                    <div class="flex flex-col items-center px-5 py-10 text-center">
                        <span class="empty-state-icon"><x-heroicon-o-book-open class="size-6" aria-hidden="true" /></span>
                        <p class="mt-3 text-sm text-muted">{{ __('Nothing of yours falls due in the next :count days.', ['count' => \App\Services\Dashboard\RoleDashboard::HOMEWORK_DAYS_AHEAD]) }}</p>
                        <a href="{{ route('admin.homework.create') }}" class="btn btn-secondary btn-sm mt-4"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add homework') }}</a>
                    </div>
                @else
                    <ul class="divide-y divide-line-soft">
                        @foreach ($homework as $item)
                            <li>
                                <a href="{{ route('admin.homework.show', $item) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors duration-150 hover:bg-slate-50/80">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-ink">{{ $item->title }}</span>
                                        <span class="block truncate text-xs text-muted">{{ collect([$item->section?->label(), $item->subject?->name])->filter()->join(', ') }}</span>
                                    </span>
                                    <span @class(['badge shrink-0', 'badge-warning' => $item->due_on->isToday(), 'badge-neutral' => ! $item->due_on->isToday()])>{{ $dueLabel($item->due_on) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>

    <div @class(['order-first flex flex-col gap-6 xl:order-last', 'xl:col-span-5' => $periods !== null || $homework !== null, 'xl:col-span-12' => $periods === null && $homework === null])>
        @if ($registers !== null || $day['holiday'])
            <section class="card" aria-labelledby="dash-attendance">
                <div class="card-header"><h2 id="dash-attendance" class="card-title">{{ __('Attendance to take today') }}</h2></div>
                @if ($day['holiday'])
                    <p class="px-5 py-4 text-sm text-muted">{{ __('No school today: :holiday.', ['holiday' => $day['holiday']]) }}</p>
                @elseif ($registers->isEmpty())
                    <p class="flex items-center gap-2 px-5 py-4 text-sm font-medium text-emerald-800"><x-heroicon-o-check-circle class="size-5" aria-hidden="true" /> {{ __('All your registers are done for today.') }}</p>
                @else
                    <ul class="divide-y divide-line-soft">
                        @foreach ($registers as $section)
                            <li class="flex items-center justify-between gap-3 px-5 py-3">
                                <span class="min-w-0 text-sm">
                                    <span class="block font-medium text-ink">{{ $section['label'] }}</span>
                                    <span class="block text-xs text-muted">{{ trans_choice(':count student|:count students', $section['students'], ['count' => $section['students']]) }}</span>
                                </span>
                                <a href="{{ $section['url'] }}" class="btn btn-primary btn-sm shrink-0">{{ __('Take attendance') }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        @if ($marks !== null && $marks->isNotEmpty())
            <section class="card" aria-labelledby="dash-marks">
                <div class="card-header"><h2 id="dash-marks" class="card-title">{{ __('Marks to enter') }}</h2></div>
                <ul class="divide-y divide-line-soft">
                    @foreach ($marks as $item)
                        <li class="flex items-center justify-between gap-4 px-5 py-3">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-ink">{{ $item['label'] }}</span>
                                <span class="mt-1.5 flex items-center gap-2">
                                    <span class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                        <span class="block h-full rounded-full bg-brand" style="width: {{ $item['students'] ? round($item['entered'] / $item['students'] * 100) : 0 }}%"></span>
                                    </span>
                                    <span class="text-xs text-muted tabular-nums">{{ __(':entered of :students entered', ['entered' => $item['entered'], 'students' => $item['students']]) }}</span>
                                </span>
                            </span>
                            <a href="{{ $item['url'] }}" class="btn btn-secondary btn-sm shrink-0">{{ __('Enter marks') }}</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($others && collect($others)->sum('count') > 0)
            @include('admin.dashboard.attention', ['attention' => $others])
        @endif
        @include('admin.dashboard.actions', ['columns' => 'grid-cols-2 sm:grid-cols-4 xl:grid-cols-2'])
    </div>
</div>
