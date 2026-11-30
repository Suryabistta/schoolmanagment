@extends('layouts.admin')

@section('title', __('Attendance register'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index')], ['label' => __('Monthly register')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Monthly register')" :description="$section ? __(':section · :month :year BS', ['section' => $section->label(), 'month' => __($months[$bsMonth]), 'year' => $bsYear]) : null">
        @if ($section && $register)
            <a href="{{ route('admin.attendance.register.export', ['section' => $section->id, 'year' => $bsYear, 'month' => $bsMonth]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
        @endif
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.attendance.register') }}" class="toolbar">
        <label for="reg-section" class="sr-only">{{ __('Section') }}</label>
        <select id="reg-section" name="section" class="form-select" required>
            <option value="">{{ __('Choose a section') }}</option>
            @foreach ($sections as $s)
                <option value="{{ $s->id }}" @selected($section?->id === $s->id)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <label for="reg-month" class="sr-only">{{ __('Month') }}</label>
        <select id="reg-month" name="month" class="form-select">
            @foreach ($months as $n => $label)
                <option value="{{ $n }}" @selected($bsMonth === $n)>{{ __($label) }}</option>
            @endforeach
        </select>
        <label for="reg-year" class="sr-only">{{ __('BS year') }}</label>
        <input id="reg-year" name="year" type="number" min="2000" max="2100" value="{{ $bsYear }}" class="form-input w-24 tabular-nums">
        <button type="submit" class="btn btn-secondary">{{ __('Show') }}</button>
    </form>

    @if (! $section)
        <x-admin.empty :title="__('Pick a section and a BS month.')" icon="table-cells" />
    @elseif (! $register)
        <x-admin.empty :title="__('That BS month is outside the supported calendar range')" icon="calendar" />
    @elseif (! $register['rows'])
        <x-admin.empty :title="__('No students in this section for that month')" icon="users" />
    @else
        <p class="mb-3 text-xs text-muted">{{ __('P present · L late · A absent · LV leave · H holiday (Saturdays and school holidays). School days so far: :count.', ['count' => $register['school_days']]) }}</p>
        <div class="card overflow-x-auto">
            <table class="w-full text-center text-xs">
                <thead class="border-b border-line-soft bg-slate-50 text-muted">
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50 px-4 py-3 text-left font-medium">{{ __('Student') }}</th>
                        @foreach ($register['days'] as $day)
                            <th class="min-w-7 px-1 py-3 font-medium tabular-nums {{ $day['holiday'] ? 'text-red-600' : '' }}" title="{{ $day['date']->translatedFormat('D') }}, {{ \App\Support\NepaliDate::format($day['date']) }}{{ $day['holiday'] ? ' – '.$day['holiday'] : '' }}">{{ $day['bs_day'] }}</th>
                        @endforeach
                        <th class="border-l border-line-soft px-2 py-3 font-medium">P</th><th class="px-2 py-3 font-medium">L</th><th class="px-2 py-3 font-medium">A</th><th class="px-2 py-3 font-medium">LV</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @foreach ($register['rows'] as $row)
                        <tr>
                            <td class="sticky left-0 z-10 bg-white px-4 py-2 text-left text-sm whitespace-nowrap text-ink">@if ($row['enrollment']->roll_no)<span class="mr-1 tabular-nums text-muted">{{ $row['enrollment']->roll_no }}.</span>@endif{{ $row['enrollment']->student->fullName() }}</td>
                            @foreach ($register['days'] as $day)
                                @php $st = $row['cells'][$day['date']->toDateString()]; @endphp
                                <td class="px-1 py-2 font-medium {{ $st ? $st->badgeClasses() : ($day['holiday'] ? 'bg-slate-50 text-slate-400' : '') }}">{{ $st?->code() ?? ($day['holiday'] ? 'H' : '') }}</td>
                            @endforeach
                            <td class="border-l border-line-soft px-2 py-2 tabular-nums">{{ $row['totals']['present'] }}</td>
                            <td class="px-2 py-2 tabular-nums">{{ $row['totals']['late'] }}</td>
                            <td class="px-2 py-2 tabular-nums">{{ $row['totals']['absent'] }}</td>
                            <td class="px-2 py-2 tabular-nums">{{ $row['totals']['leave'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
