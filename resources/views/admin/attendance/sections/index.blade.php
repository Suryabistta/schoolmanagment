@extends('layouts.admin')

@section('title', 'Attendance')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Attendance']]" />@endsection

@section('content')
    <x-admin.page-header title="Attendance" description="Daily student attendance by section.">
        <a href="{{ route('admin.attendance.register') }}" class="btn btn-secondary">Monthly register</a>
        @can('manage-school-structure')
            <a href="{{ route('admin.attendance.holidays.index') }}" class="btn btn-secondary">Holidays</a>
        @endcan
        @if (module_enabled('staff') && auth()->user()->can('manage-staff'))
            <a href="{{ route('admin.attendance.staff.edit', ['date' => $date->toDateString()]) }}" class="btn btn-secondary">Staff attendance</a>
        @endif
    </x-admin.page-header>

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.index')])

    @if ($holiday)
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Holiday: {{ $holiday }}. Attendance is not taken.</p>
    @endif

    @if ($sections->isEmpty())
        <x-admin.empty title="No sections to show" icon="calendar-days">Teachers see the sections they are class teacher of.</x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">Section</th>
                    <th class="px-4 py-3 font-medium">Marked</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($sections as $section)
                @php $done = (int) ($marked[$section->id] ?? 0); $size = (int) ($sizes[$section->id] ?? 0); @endphp
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3 font-medium text-ink">{{ $section->label() }}</td>
                    <td class="px-4 py-3 text-muted">{{ $done }} / {{ $size }} @if ($size && $done >= $size)<span class="ml-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Done</span>@endif</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.attendance.sections.edit', [$section, 'date' => $date->toDateString()]) }}" class="text-sm font-medium text-link hover:underline">Open</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.attendance.register', ['section' => $section->id]) }}" class="text-sm font-medium text-link hover:underline">Register</a>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
