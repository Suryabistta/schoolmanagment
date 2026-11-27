@extends('layouts.admin')

@section('title', __('Attendance'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Attendance')" :description="$date->translatedFormat('l').', '.\App\Support\NepaliDate::format($date)" />

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.index')])

    @if ($holiday)
        <p class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">{{ __('Holiday: :name. Attendance is not taken.', ['name' => $holiday]) }}</p>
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
                <tr>
                    <td class="px-4 py-3 font-medium text-ink">{{ $section->label() }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-2">
                            <span class="tabular-nums text-muted">{{ $done }} / {{ $size }}</span>
                            @if ($size && $done >= $size)<span class="badge badge-success">{{ __('Done') }}</span>@endif
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.attendance.sections.edit', [$section, 'date' => $date->toDateString()]) }}" class="link-action">{{ __('Open') }}</a>
                            <a href="{{ route('admin.attendance.register', ['section' => $section->id]) }}" class="link-action">{{ __('Register') }}</a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
