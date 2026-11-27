@extends('layouts.admin')

@section('title', __('Attendance'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Attendance')" :description="__('Daily student attendance by section.')">
        <a href="{{ route('admin.attendance.register') }}" class="btn btn-secondary">{{ __('Monthly register') }}</a>
        @can('manage-school-structure')
            <a href="{{ route('admin.attendance.holidays.index') }}" class="btn btn-secondary">{{ __('Holidays') }}</a>
        @endcan
        @if (module_enabled('staff') && auth()->user()->can('manage-staff'))
            <a href="{{ route('admin.attendance.staff.edit', ['date' => $date->toDateString()]) }}" class="btn btn-secondary">{{ __('Staff attendance') }}</a>
        @endif
    </x-admin.page-header>

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.index')])

    @if ($holiday)
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ __('Holiday: :name. Attendance is not taken.', ['name' => $holiday]) }}</p>
    @endif

    @if ($sections->isEmpty())
        <x-admin.empty :title="__('No sections to show')" icon="calendar-days">{{ __('Teachers see the sections they are class teacher of.') }}</x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Section') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Marked') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($sections as $section)
                @php $done = (int) ($marked[$section->id] ?? 0); $size = (int) ($sizes[$section->id] ?? 0); @endphp
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3 font-medium text-ink">{{ $section->label() }}</td>
                    <td class="px-4 py-3 text-muted">{{ $done }} / {{ $size }} @if ($size && $done >= $size)<span class="badge ml-1 bg-emerald-50 text-emerald-800">{{ __('Done') }}</span>@endif</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.attendance.sections.edit', [$section, 'date' => $date->toDateString()]) }}" class="link-action">{{ __('Open') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.attendance.register', ['section' => $section->id]) }}" class="link-action">{{ __('Register') }}</a>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
