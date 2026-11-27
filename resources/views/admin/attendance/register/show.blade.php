@extends('layouts.admin')

@section('title', __('Attendance register'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index')], ['label' => __('Monthly register')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Monthly register')" :description="$section ? __(':section · :month :year BS', ['section' => $section->label(), 'month' => __($months[$bsMonth]), 'year' => $bsYear]) : __('Pick a section and a BS month.')">
        @if ($section && $register)
            <a href="{{ route('admin.attendance.register.export', ['section' => $section->id, 'year' => $bsYear, 'month' => $bsMonth]) }}" class="btn btn-secondary">{{ __('Export CSV') }}</a>
        @endif
    </x-admin.page-header>

    <form method="GET" action="{{ route('admin.attendance.register') }}" class="panel mb-6 flex flex-wrap items-end gap-3 p-4">
        <div>
            <label for="reg-section" class="form-label">{{ __('Section') }}</label>
            <select id="reg-section" name="section" class="form-input w-auto" required>
                <option value="">{{ __('Choose') }}</option>
                @foreach ($sections as $s)
                    <option value="{{ $s->id }}" @selected($section?->id === $s->id)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="reg-year" class="form-label">{{ __('BS year') }}</label>
            <input id="reg-year" name="year" type="number" min="2000" max="2100" value="{{ $bsYear }}" class="form-input w-28">
        </div>
        <div>
            <label for="reg-month" class="form-label">{{ __('Month') }}</label>
            <select id="reg-month" name="month" class="form-input w-auto">
                @foreach ($months as $n => $label)
                    <option value="{{ $n }}" @selected($bsMonth === $n)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">{{ __('Show') }}</button>
    </form>

    @if ($section && ! $register)
        <x-admin.empty :title="__('That BS month is outside the supported calendar range')" icon="calendar" />
    @elseif ($register)
        @if (! $register['rows'])
            <x-admin.empty :title="__('No students in this section for that month')" icon="users" />
        @else
            <p class="mb-2 text-sm text-muted">{{ __('P present · L late · A absent · LV leave · H holiday (Saturdays and school holidays). School days so far: :count.', ['count' => $register['school_days']]) }}</p>
            <div class="panel overflow-x-auto">
                <table class="w-full text-center text-xs">
                    <thead class="border-b border-line bg-surface text-muted">
                        <tr>
                            <th class="sticky left-0 bg-surface px-3 py-2 text-left font-medium">{{ __('Student') }}</th>
                            @foreach ($register['days'] as $day)
                                <th class="px-1 py-2 font-medium {{ $day['holiday'] ? 'text-red-600' : '' }}" title="{{ $day['date']->translatedFormat('D') }}, {{ \App\Support\NepaliDate::format($day['date']) }}{{ $day['holiday'] ? ' – '.$day['holiday'] : '' }}">{{ $day['bs_day'] }}</th>
                            @endforeach
                            <th class="px-2 py-2 font-medium">P</th><th class="px-2 py-2 font-medium">L</th><th class="px-2 py-2 font-medium">A</th><th class="px-2 py-2 font-medium">LV</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($register['rows'] as $row)
                            <tr>
                                <td class="sticky left-0 bg-white px-3 py-1.5 text-left whitespace-nowrap text-ink">{{ $row['enrollment']->roll_no ? $row['enrollment']->roll_no.'. ' : '' }}{{ $row['enrollment']->student->fullName() }}</td>
                                @foreach ($register['days'] as $day)
                                    @php $st = $row['cells'][$day['date']->toDateString()]; @endphp
                                    <td class="px-1 py-1.5 {{ $st ? $st->badgeClasses() : ($day['holiday'] ? 'bg-slate-50 text-slate-400' : '') }}">{{ $st?->code() ?? ($day['holiday'] ? 'H' : '') }}</td>
                                @endforeach
                                <td class="px-2 py-1.5">{{ $row['totals']['present'] }}</td>
                                <td class="px-2 py-1.5">{{ $row['totals']['late'] }}</td>
                                <td class="px-2 py-1.5">{{ $row['totals']['absent'] }}</td>
                                <td class="px-2 py-1.5">{{ $row['totals']['leave'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
@endsection
