@extends('layouts.admin')

@section('title', __('Gate passes'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Gate passes')]]" />
@endsection

@section('content')
    {{-- Dates in table cells: the AD date on one line, the BS date in brackets under it (when both are shown). --}}
    @php
        $dateLines = fn ($date, bool $withTime = false) => str_replace(' (', '<br>(', e(\App\Support\NepaliDate::format($date, withTime: $withTime)));
    @endphp
    @php($passTypes = ['day_outpass' => __('Day outpass'), 'homepass' => __('Homepass'), 'medical' => __('Medical'), 'emergency' => __('Emergency')])
    <x-admin.page-header :title="__('Gate passes')" :description="__('Mark each pass at the gate when the student leaves and when they come back.')">
        <a href="{{ route('admin.outpass.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Issue gate pass') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Passes issued') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_passes']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Waiting for approval') }}</p>
            <p class="kpi-value">{{ number_format($stats['pending_approval']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Outside now') }}</p>
            <p class="kpi-value">{{ number_format($stats['currently_departed']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Returned today') }}</p>
            <p class="kpi-value">{{ number_format($stats['returned_today']) }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.outpass.index') }}" class="toolbar" role="search">
        @if (request()->filled('pass_type'))<input type="hidden" name="pass_type" value="{{ request('pass_type') }}">@endif
        <div class="toolbar-search">
            <x-heroicon-o-magnifying-glass class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
            <label for="outpass-search" class="sr-only">{{ __('Search student name or admission no.') }}</label>
            <input id="outpass-search" type="search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="{{ __('Search student name or admission no...') }}" class="form-input">
        </div>
        <label for="outpass-status" class="sr-only">{{ __('Status') }}</label>
        <select id="outpass-status" name="status" class="form-select">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['approved' => __('Approved'), 'departed' => __('Outside'), 'returned' => __('Back on campus')] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('Filter') }}</button>
        @if (request()->hasAny(['search', 'status', 'pass_type']))
            <a href="{{ route('admin.outpass.index') }}" class="btn btn-ghost">{{ __('Clear') }}</a>
        @endif
    </form>

    @if ($outpasses->isEmpty())
        @if (request()->hasAny(['search', 'status', 'pass_type']))
            <x-admin.empty :title="__('No gate passes match these filters')" icon="arrow-right-on-rectangle" />
        @else
            <x-admin.empty :title="__('No gate passes yet')" icon="arrow-right-on-rectangle" :action="route('admin.outpass.create')" :action-label="__('Issue gate pass')">{{ __('Issue a pass when a student needs to leave the campus during school or hostel hours.') }}</x-admin.empty>
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Pass') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Leaves') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Back by') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Guardian') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($outpasses as $pass)
                <tr>
                    <td class="min-w-36 px-4 py-3">
                        <span class="block font-medium text-ink">{{ $pass->student?->fullName() }}</span>
                        <span class="block text-xs whitespace-nowrap text-muted">{{ $pass->student?->admission_no }}</span>
                    </td>
                    <td class="min-w-40 px-4 py-3">
                        <span class="block text-ink">{{ $passTypes[$pass->pass_type] ?? \Illuminate\Support\Str::headline($pass->pass_type) }}</span>
                        <span class="block text-xs text-muted">{{ $pass->reason }}</span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{!! $dateLines($pass->departure_at, true) !!}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{!! $dateLines($pass->expected_return_at, true) !!}</td>
                    <td class="min-w-32 px-4 py-3">
                        <span class="block text-ink">{{ $pass->guardian_name ?? '—' }}</span>
                        @if ($pass->guardian_phone)<span class="block text-xs text-muted tabular-nums">{{ $pass->guardian_phone }}</span>@endif
                    </td>
                    <td class="px-4 py-3">
                        @if ($pass->status === 'returned')
                            <span class="badge badge-success">{{ __('Back on campus') }}</span>
                        @elseif ($pass->status === 'departed')
                            <span class="badge badge-warning">{{ __('Outside') }}</span>
                        @elseif ($pass->status === 'approved')
                            <span class="badge badge-info">{{ __('Approved') }}</span>
                        @else
                            <span class="badge badge-neutral">{{ __('Pending') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.outpass.slip', $pass) }}" target="_blank" class="link-action">{{ __('Slip') }}</a>
                            @if ($pass->status === 'approved')
                                <form method="POST" action="{{ route('admin.outpass.depart', $pass) }}" data-confirm="{{ __('Confirm student has exited gate?') }}">
                                    @csrf
                                    <button type="submit" class="link-action whitespace-nowrap">{{ __('Mark exit') }}</button>
                                </form>
                            @elseif ($pass->status === 'departed')
                                <form method="POST" action="{{ route('admin.outpass.return', $pass) }}" data-confirm="{{ __('Confirm student has returned to campus?') }}">
                                    @csrf
                                    <button type="submit" class="link-action whitespace-nowrap">{{ __('Mark return') }}</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-6">{{ $outpasses->links() }}</div>
    @endif
@endsection
