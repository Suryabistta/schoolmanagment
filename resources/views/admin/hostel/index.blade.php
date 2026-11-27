@extends('layouts.admin')

@section('title', __('Hostel'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Hostel')]]" />
@endsection

@section('content')
    @php($hostelTypes = ['boys' => __('Boys Hostel'), 'girls' => __('Girls Hostel'), 'co-ed' => __('Co-Ed Hostel')])
    <x-admin.page-header :title="__('Hostel')" :description="__('Boarding buildings, their rooms and beds, and who sleeps where.')">
        <a href="{{ route('admin.hostel.buildings.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add building') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Buildings') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_buildings']) }}</p>
            <p class="kpi-note">{{ trans_choice(':count room|:count rooms', $stats['total_rooms'], ['count' => number_format($stats['total_rooms'])]) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Beds') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_beds']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Occupied') }}</p>
            <p class="kpi-value">{{ number_format($stats['occupied_beds']) }}</p>
            <p class="kpi-note">{{ __('Boarders living there now') }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Vacant') }}</p>
            <p class="kpi-value">{{ number_format($stats['vacant_beds']) }}</p>
            <p class="kpi-note">{{ __('Beds free to allocate') }}</p>
        </div>
    </div>

    @if ($buildings->isEmpty())
        <x-admin.empty :title="__('No hostel buildings yet')" icon="home-modern" :action="route('admin.hostel.buildings.create')" :action-label="__('Add a building')">{{ __('Add each boarding house, then its rooms and beds.') }}</x-admin.empty>
    @else
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($buildings as $b)
                <section class="card flex flex-col" aria-labelledby="building-{{ $b->id }}">
                    <div class="flex-1 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h2 id="building-{{ $b->id }}" class="card-title">
                                <a href="{{ route('admin.hostel.rooms', $b) }}" class="hover:text-brand">{{ $b->name }}</a>
                            </h2>
                            <span class="badge badge-neutral">{{ $hostelTypes[$b->type] ?? __(':type Hostel', ['type' => $b->type]) }}</span>
                        </div>
                        <p class="mt-0.5 text-sm text-muted">{{ $b->address ?? __('On Campus') }}</p>
                        <dl class="mt-4 divide-y divide-line-soft border-t border-line-soft text-sm">
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted">{{ __('Warden') }}</dt>
                                <dd class="text-right text-ink">{{ $b->warden_name }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-2">
                                <dt class="text-muted">{{ __('Phone') }}</dt>
                                <dd class="text-right text-ink tabular-nums">{{ $b->warden_phone }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 pt-2">
                                <dt class="text-muted">{{ __('Rooms') }}</dt>
                                <dd class="text-right text-ink tabular-nums">{{ number_format($b->rooms_count) }}</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft px-5 py-3">
                        <a href="{{ route('admin.hostel.rooms', $b) }}" class="card-link">{{ __('Rooms & beds') }} <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" /></a>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.hostel.buildings.edit', $b) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.hostel.buildings.destroy', $b)" what="“{{ $b->name }}”" :confirm="__('Delete this hostel and its rooms?')" />
                        </div>
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
