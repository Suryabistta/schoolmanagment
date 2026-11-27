@extends('layouts.admin')

@section('title', __('Staff attendance'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index')], ['label' => __('Staff')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Staff attendance')" :description="\App\Support\NepaliDate::format($date)">
        <a href="{{ route('admin.attendance.staff.report') }}" class="btn btn-secondary"><x-heroicon-o-chart-bar class="size-4" aria-hidden="true" /> {{ __('Monthly report') }}</a>
    </x-admin.page-header>

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.staff.edit')])

    @if ($holiday)
        <p class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ __('Holiday: :name.', ['name' => $holiday]) }}</p>
    @endif

    @if ($staff->isEmpty())
        <x-admin.empty :title="__('No active staff')" icon="briefcase" />
    @else
        <form method="POST" action="{{ route('admin.attendance.staff.update') }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            @method('PUT')
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <div class="mb-3 flex justify-end">
                <button type="button" class="btn btn-secondary" @click="$root.querySelectorAll('input[type=radio][value=present]').forEach(r => r.checked = true)">{{ __('Mark all present') }}</button>
            </div>
            <x-admin.table>
                <x-slot:head>
                    <tr>@foreach ([__('Name'), __('Status'), __('Remark')] as $h)<th class="px-4 py-3 font-medium">{{ $h }}</th>@endforeach</tr>
                </x-slot:head>
                @foreach ($staff as $member)
                    @php $record = $records->get($member->id); @endphp
                    <tr>
                        <td class="px-4 py-2 font-medium text-ink">{{ $member->name }}@if ($member->designation)<span class="block text-xs text-muted">{{ $member->designation }}</span>@endif</td>
                        <td class="px-4 py-2">
                            <fieldset class="flex flex-wrap gap-3">
                                <legend class="sr-only">{{ __('Status of :name', ['name' => $member->name]) }}</legend>
                                @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                    <label class="inline-flex items-center gap-1 text-sm">
                                        <input type="radio" name="attendance[{{ $member->id }}][status]" value="{{ $status->value }}" @checked($record?->status === $status) required>
                                        {{ $status->label() }}
                                    </label>
                                @endforeach
                            </fieldset>
                        </td>
                        <td class="px-4 py-2">
                            <label for="sremark-{{ $member->id }}" class="sr-only">{{ __('Remark') }}</label>
                            <input id="sremark-{{ $member->id }}" name="attendance[{{ $member->id }}][remark]" value="{{ $record?->remark }}" maxlength="150" class="form-input">
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <div class="mt-4 flex justify-end"><button type="submit" class="btn btn-primary" :disabled="saving">{{ __('Save staff attendance') }}</button></div>
        </form>
    @endif
@endsection
