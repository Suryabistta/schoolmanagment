@extends('layouts.admin')

@php $editable = $canMark && ! $locked && ! $future && ! $holiday && $year; @endphp

@section('title', __('Attendance – :section', ['section' => $section->label()]))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index', ['date' => $date->toDateString()])], ['label' => $section->label()]]" />@endsection

@section('content')
    <x-admin.page-header :title="$section->label()" :description="__('Attendance for :date', ['date' => \App\Support\NepaliDate::format($date)])">
        <a href="{{ route('admin.attendance.register', ['section' => $section->id]) }}" class="btn btn-secondary"><x-heroicon-o-table-cells class="size-4" aria-hidden="true" /> {{ __('Monthly register') }}</a>
    </x-admin.page-header>

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.sections.edit', $section)])

    @if ($holiday)
        <p class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">{{ __('Holiday: :name. Attendance is not taken.', ['name' => $holiday]) }}</p>
    @elseif ($future)
        <p class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">{{ __('This date is in the future.') }}</p>
    @elseif ($locked)
        <p class="mb-6 rounded-(--radius-control) border border-line bg-surface px-4 py-3 text-sm text-muted" role="status">{{ __('Locked: attendance older than :days days can only be changed by a school admin.', ['days' => $lockDays]) }}</p>
    @elseif (! $canMark)
        <p class="mb-6 rounded-(--radius-control) border border-line bg-surface px-4 py-3 text-sm text-muted" role="status">{{ __('Read-only.') }}</p>
    @endif

    @if ($enrollments->isEmpty())
        <x-admin.empty :title="__('No active students in this section')" icon="users" />
    @else
        <form method="POST" action="{{ route('admin.attendance.sections.update', $section) }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            @method('PUT')
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">

            @if ($editable)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-muted">{{ trans_choice(':count student|:count students', $enrollments->count(), ['count' => $enrollments->count()]) }}</p>
                    <button type="button" class="btn btn-secondary" @click="$root.querySelectorAll('input[type=radio][value=present]').forEach(r => r.checked = true)"><x-heroicon-o-check-circle class="size-4" aria-hidden="true" /> {{ __('Mark all present') }}</button>
                </div>
            @endif

            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                        <th class="px-4 py-3 font-medium">{{ __('Remark') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($enrollments as $enrollment)
                    @php $record = $records->get($enrollment->id); $current = $record?->status?->value; @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-baseline gap-2">
                                <span class="w-6 shrink-0 text-right text-xs tabular-nums text-muted" title="{{ __('Roll') }}">{{ $enrollment->roll_no ?? '—' }}</span>
                                <span class="font-medium text-ink">{{ $enrollment->student->fullName() }}</span>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($editable)
                                <fieldset class="flex flex-wrap gap-x-4 gap-y-2">
                                    <legend class="sr-only">{{ __('Status of :name', ['name' => $enrollment->student->fullName()]) }}</legend>
                                    @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                        <label class="inline-flex items-center gap-1.5 text-sm text-ink">
                                            <input type="radio" name="attendance[{{ $enrollment->id }}][status]" value="{{ $status->value }}" @checked($current === $status->value) required class="size-4 accent-brand">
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
                        <td class="px-4 py-3">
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
                <x-admin.form-actions :cancel="route('admin.attendance.index', ['date' => $date->toDateString()])" :submit="__('Save attendance')" />
            @endif
        </form>
    @endif
@endsection
