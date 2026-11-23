@extends('layouts.admin')

@section('title', 'Staff attendance report')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Staff attendance', 'url' => route('admin.attendance.staff.edit')], ['label' => 'Monthly report']]" />@endsection

@section('content')
    <x-admin.page-header title="Staff attendance, {{ $label }}" description="{{ $schoolDays }} school days so far this month.">
        <a href="{{ route('admin.attendance.staff.report', ['year' => $year, 'month' => $month, 'export' => 1]) }}" class="btn btn-secondary"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" /> Export CSV</a>
    </x-admin.page-header>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-3">
        <div><label for="r-month" class="form-label">Month</label>
            <select id="r-month" name="month" class="form-input">@foreach (\App\Services\Attendance\AttendanceService::BS_MONTHS as $n => $m)<option value="{{ $n }}" @selected($n === $month)>{{ $m }}</option>@endforeach</select></div>
        <div><label for="r-year" class="form-label">Year (BS)</label><input id="r-year" name="year" type="number" value="{{ $year }}" class="form-input w-28"></div>
        <button class="btn btn-secondary">Show</button>
    </form>

    <x-admin.table>
        <x-slot:head><tr>
            <th class="px-4 py-3 font-medium">Staff</th><th class="px-4 py-3 text-right font-medium">Present</th><th class="px-4 py-3 text-right font-medium">Late</th>
            <th class="px-4 py-3 text-right font-medium">Absent</th><th class="px-4 py-3 text-right font-medium">Leave</th><th class="px-4 py-3 text-right font-medium">Attendance</th>
        </tr></x-slot:head>
        @foreach ($rows as $r)
            <tr>
                <td class="px-4 py-3"><span class="font-medium text-ink">{{ $r['name'] }}</span>@if ($r['designation'])<span class="block text-xs text-muted">{{ $r['designation'] }}</span>@endif</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $r['present'] }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $r['late'] }}</td>
                <td class="px-4 py-3 text-right tabular-nums {{ $r['absent'] ? 'text-red-700' : '' }}">{{ $r['absent'] }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $r['leave'] }}</td>
                <td class="px-4 py-3 text-right tabular-nums">{{ $r['percent'] === null ? '–' : $r['percent'].'%' }}</td>
            </tr>
        @endforeach
    </x-admin.table>
@endsection
