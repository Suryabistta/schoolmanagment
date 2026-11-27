@extends('layouts.admin')

@php $editable = $canMark && ! $locked && ! $future && ! $holiday && $year; @endphp

@section('title', __('Attendance – :section', ['section' => $section->label()]))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index', ['date' => $date->toDateString()])], ['label' => $section->label()]]" />@endsection

@section('content')
    <x-admin.page-header :title="$section->label()" :description="__('Attendance for :date', ['date' => \App\Support\NepaliDate::format($date)])">
        <a href="{{ route('admin.attendance.register', ['section' => $section->id]) }}" class="btn btn-secondary">{{ __('Monthly register') }}</a>
    </x-admin.page-header>

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.sections.edit', $section)])

    @if ($holiday)
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ __('Holiday: :name. Attendance is not taken.', ['name' => $holiday]) }}</p>
    @elseif ($future)
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ __('This date is in the future.') }}</p>
    @elseif ($locked)
        <p class="mb-4 rounded-lg bg-slate-100 p-3 text-sm text-slate-700">{{ __('Locked: attendance older than :days days can only be changed by a school admin.', ['days' => $lockDays]) }}</p>
    @elseif (! $canMark)
        <p class="mb-4 rounded-lg bg-slate-100 p-3 text-sm text-slate-700">{{ __('Read-only.') }}</p>
    @endif

    @if ($enrollments->isEmpty())
        <x-admin.empty :title="__('No active students in this section')" icon="users" />
    @else
        <form method="POST" action="{{ route('admin.attendance.sections.update', $section) }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            @method('PUT')
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">

            @if ($editable)
                <div class="mb-3 flex justify-end">
                    <button type="button" class="btn btn-secondary" @click="$root.querySelectorAll('input[type=radio][value=present]').forEach(r => r.checked = true)">{{ __('Mark all present') }}</button>
                </div>
            @endif

            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Roll') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Remark') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($enrollments as $enrollment)
                    @php $record = $records->get($enrollment->id); $current = $record?->status?->value; @endphp
                    <tr>
                        <td class="px-4 py-2 text-muted">{{ $enrollment->roll_no ?? '—' }}</td>
                        <td class="px-4 py-2 font-medium text-ink">{{ $enrollment->student->fullName() }}</td>
                        <td class="px-4 py-2">
                            @if ($editable)
                                <fieldset class="flex flex-wrap gap-3">
                                    <legend class="sr-only">{{ __('Status of :name', ['name' => $enrollment->student->fullName()]) }}</legend>
                                    @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                        <label class="inline-flex items-center gap-1 text-sm">
                                            <input type="radio" name="attendance[{{ $enrollment->id }}][status]" value="{{ $status->value }}" @checked($current === $status->value) required>
                                            {{ $status->label() }}
                                        </label>
                                    @endforeach
                                </fieldset>
                            @elseif ($record)
                                <span class="badge {{ $record->status->badgeClasses() }}">{{ $record->status->label() }}</span>
                            @else
                                <span class="text-muted">{{ __('Not marked') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-2">
                            @if ($editable)
                                <label for="remark-{{ $enrollment->id }}" class="sr-only">{{ __('Remark') }}</label>
                                <input id="remark-{{ $enrollment->id }}" name="attendance[{{ $enrollment->id }}][remark]" value="{{ $record?->remark }}" maxlength="150" class="form-input">
                            @else
                                <span class="text-muted">{{ $record?->remark }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>

            @if ($editable)
                <div class="mt-4 flex justify-end">
                    <button type="submit" class="btn btn-primary" :disabled="saving">{{ __('Save attendance') }}</button>
                </div>
            @endif
        </form>
    @endif
@endsection
