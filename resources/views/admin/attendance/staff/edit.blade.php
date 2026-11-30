@extends('layouts.admin')

@section('title', __('Staff attendance'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Attendance'), 'url' => route('admin.attendance.index')], ['label' => __('Staff')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Staff attendance')" :description="$date->translatedFormat('l').', '.\App\Support\NepaliDate::format($date)">
        <a href="{{ route('admin.attendance.staff.report') }}" class="btn btn-secondary"><x-heroicon-o-chart-bar class="size-4" aria-hidden="true" /> {{ __('Monthly report') }}</a>
    </x-admin.page-header>

    @include('admin.attendance.partials.date-picker', ['action' => route('admin.attendance.staff.edit')])

    @if ($holiday)
        <p class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">{{ __('Holiday: :name.', ['name' => $holiday]) }}</p>
    @endif

    @if ($staff->isEmpty())
        <x-admin.empty :title="__('No active staff')" icon="briefcase" />
    @else
        <form method="POST" action="{{ route('admin.attendance.staff.update') }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            @method('PUT')
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">{{ trans_choice(':count staff member|:count staff members', $staff->count(), ['count' => $staff->count()]) }}</p>
                <button type="button" class="btn btn-secondary" @click="$root.querySelectorAll('input[type=radio][value=present]').forEach(r => r.checked = true)"><x-heroicon-o-check-circle class="size-4" aria-hidden="true" /> {{ __('Mark all present') }}</button>
            </div>
            <x-admin.table>
                <x-slot:head>
                    <tr>@foreach ([__('Name'), __('Status'), __('Remark')] as $h)<th class="px-4 py-3 font-medium">{{ $h }}</th>@endforeach</tr>
                </x-slot:head>
                @foreach ($staff as $member)
                    @php $record = $records->get($member->id); @endphp
                    <tr>
                        <td class="px-4 py-3"><span class="font-medium text-ink">{{ $member->name }}</span>@if ($member->designation)<span class="block text-xs text-muted">{{ $member->designation }}</span>@endif
                            @if ($record?->check_in_at)
                                <span class="block text-xs text-muted">{{ __('Checked in :in', ['in' => $record->check_in_at->format('H:i')]) }}@if ($record->check_out_at) · {{ __('out :out', ['out' => $record->check_out_at->format('H:i')]) }}@endif ({{ __('app') }})</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <fieldset class="flex flex-wrap gap-x-4 gap-y-2">
                                <legend class="sr-only">{{ __('Status of :name', ['name' => $member->name]) }}</legend>
                                @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                                    <label class="inline-flex items-center gap-1.5 text-sm text-ink">
                                        <input type="radio" name="attendance[{{ $member->id }}][status]" value="{{ $status->value }}" @checked($record?->status === $status) required class="size-4 accent-brand">
                                        {{ $status->label() }}
                                    </label>
                                @endforeach
                            </fieldset>
                        </td>
                        <td class="px-4 py-3">
                            <label for="sremark-{{ $member->id }}" class="sr-only">{{ __('Remark') }}</label>
                            <input id="sremark-{{ $member->id }}" name="attendance[{{ $member->id }}][remark]" value="{{ $record?->remark }}" maxlength="150" class="form-input">
                        </td>
                    </tr>
                @endforeach
            </x-admin.table>
            <x-admin.form-actions :cancel="route('admin.attendance.staff.edit')" :submit="__('Save staff attendance')" />
        </form>
    @endif
@endsection
