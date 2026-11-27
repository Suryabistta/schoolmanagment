@extends('layouts.admin')

@section('title', __('Bed allocations'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel'), 'url' => route('admin.hostel.index')],
        ['label' => __('Bed allocations')]
    ]" />
@endsection

@section('content')
    {{-- Dates in table cells: the AD date on one line, the BS date in brackets under it (when both are shown). --}}
    @php
        $dateLines = fn ($date, bool $withTime = false) => str_replace(' (', '<br>(', e(\App\Support\NepaliDate::format($date, withTime: $withTime)));
    @endphp
    <x-admin.page-header :title="__('Bed allocations')" :description="__('Which student sleeps in which bed, and when they moved in or left.')">
        <a href="{{ route('admin.hostel.allocations.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Allocate bed') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Name or admission no.')">
        <label for="filter-building" class="sr-only">{{ __('Hostel') }}</label>
        <select id="filter-building" name="building" class="form-select">
            <option value="">{{ __('All hostels') }}</option>
            @foreach ($buildings as $value => $label)
                <option value="{{ $value }}" @selected((string) request('building') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select">
            @foreach (['allocated' => __('Living there now'), 'vacated' => __('Left (vacated)'), 'all' => __('Everyone')] as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($allocations->isEmpty())
        @if (request()->hasAny(['q', 'building', 'status']))
            <x-admin.empty :title="__('No bed allocations match these filters.')" icon="user-group" />
        @else
            <x-admin.empty :title="__('No students in the hostel yet')" icon="user-group" :action="route('admin.hostel.allocations.create')" :action-label="__('Allocate a bed')">{{ __('Give each boarding student a room and a bed.') }}</x-admin.empty>
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Hostel & Room') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Bed') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Since') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($allocations as $a)
                <tr>
                    <td class="px-4 py-3">
                        <span class="block font-medium text-ink">{{ $a->student?->fullName() }}</span>
                        <span class="block text-xs text-muted">{{ $a->student?->admission_no }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="block text-ink">{{ $a->room?->building?->name }}</span>
                        <span class="block text-xs text-muted">{{ __('Room :room (:type)', ['room' => $a->room?->room_no, 'type' => __(ucfirst((string) $a->room?->room_type))]) }}</span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-ink tabular-nums">{{ $a->bed_no }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted tabular-nums">{!! $dateLines($a->allocated_at) !!}</td>
                    <td class="px-4 py-3">
                        @if ($a->status === 'allocated')
                            <span class="badge badge-success">{{ __('Allocated') }}</span>
                        @else
                            <span class="badge badge-neutral">{{ __('Vacated') }}</span>
                            <span class="mt-1 block text-xs text-muted">{{ __('Vacated on :date', ['date' => \App\Support\NepaliDate::format($a->vacated_at)]) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">@if ($a->status === 'allocated')<div class="flex justify-end gap-3">
                            <form method="POST" action="{{ route('admin.hostel.allocations.vacate', $a) }}" data-confirm="{{ __('Mark this bed vacated by the student?') }}">
                                @csrf
                                <button type="submit" class="link-action text-red-700">{{ __('Vacate bed') }}</button>
                            </form>
                        </div>@endif</td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-6">{{ $allocations->links() }}</div>
    @endif
@endsection
