@extends('layouts.admin')

@section('title', __('Staff attendance report'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Staff attendance'), 'url' => route('admin.attendance.staff.edit')], ['label' => __('Monthly report')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Staff attendance, :month', ['month' => __(\App\Services\Attendance\AttendanceService::BS_MONTHS[$month]).' '.$year])" :description="__(':count school days so far this month.', ['count' => $schoolDays])">
        <a href="{{ route('admin.attendance.staff.report', ['year' => $year, 'month' => $month, 'export' => 1]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> {{ __('Export CSV') }}</a>
    </x-admin.page-header>

    <form method="GET" class="toolbar">
        <label for="r-month" class="sr-only">{{ __('Month') }}</label>
        <select id="r-month" name="month" class="form-select">@foreach (\App\Services\Attendance\AttendanceService::BS_MONTHS as $n => $m)<option value="{{ $n }}" @selected($n === $month)>{{ __($m) }}</option>@endforeach</select>
        <label for="r-year" class="sr-only">{{ __('Year (BS)') }}</label>
        <input id="r-year" name="year" type="number" value="{{ $year }}" class="form-input w-24 tabular-nums">
        <button class="btn btn-secondary">{{ __('Show') }}</button>
    </form>

    @if (count($rows) === 0)
        <x-admin.empty :title="__('No staff members found.')" icon="briefcase" />
    @else
        <x-admin.table>
            <x-slot:head><tr>
                <th class="px-4 py-3 font-medium">{{ __('Staff') }}</th>
                @foreach ([__('Present'), __('Late'), __('Absent'), __('Leave'), __('Attendance')] as $h)<th class="px-4 py-3 text-right font-medium">{{ $h }}</th>@endforeach
            </tr></x-slot:head>
            @foreach ($rows as $r)
                <tr>
                    <td class="px-4 py-3"><span class="font-medium text-ink">{{ $r['name'] }}</span>@if ($r['designation'])<span class="block text-xs text-muted">{{ $r['designation'] }}</span>@endif</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $r['present'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $r['late'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums {{ $r['absent'] ? 'font-medium text-red-700' : '' }}">{{ $r['absent'] }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $r['leave'] }}</td>
                    <td class="px-4 py-3 text-right font-medium tabular-nums text-ink">{{ $r['percent'] === null ? '–' : $r['percent'].'%' }}</td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
