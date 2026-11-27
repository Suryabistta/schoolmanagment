@extends('layouts.admin')

@section('title', __('Transport'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Transport')]]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Transport')" :description="__('School buses and vans, with their drivers and the routes they run.')">
        <a href="{{ route('admin.transport.vehicles.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add vehicle') }}</a>
    </x-admin.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card kpi">
            <p class="kpi-label">{{ __('Vehicles') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_vehicles']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Routes') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_routes']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Pickup stops') }}</p>
            <p class="kpi-value">{{ number_format($stats['total_stops']) }}</p>
        </div>
        <div class="card kpi">
            <p class="kpi-label">{{ __('Students on the bus') }}</p>
            <p class="kpi-value">{{ number_format($stats['assigned_students']) }}</p>
        </div>
    </div>

    @if ($vehicles->isEmpty())
        <x-admin.empty :title="__('No vehicles yet')" icon="truck" :action="route('admin.transport.vehicles.create')" :action-label="__('Add a vehicle')">{{ __('Add each bus or van with its driver, then give it a route.') }}</x-admin.empty>
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Vehicle no.') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Model') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Driver') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Helper') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Routes') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($vehicles as $vehicle)
                <tr>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <a href="{{ route('admin.transport.vehicles.edit', $vehicle) }}" class="font-medium text-ink hover:text-brand">{{ $vehicle->bus_no }}</a>
                    </td>
                    <td class="px-4 py-3">
                        <span class="block text-ink">{{ $vehicle->model ?? __('Standard bus') }}</span>
                        <span class="block text-xs text-muted">{{ trans_choice(':count seat|:count seats', $vehicle->capacity) }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="block text-ink">{{ $vehicle->driver_name }}</span>
                        <span class="block text-xs text-muted tabular-nums">{{ $vehicle->driver_phone }}</span>
                    </td>
                    <td class="px-4 py-3">
                        @if ($vehicle->helper_name)
                            <span class="block text-ink">{{ $vehicle->helper_name }}</span>
                            <span class="block text-xs text-muted tabular-nums">{{ $vehicle->helper_phone }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ trans_choice(':count route|:count routes', $vehicle->routes_count) }}</td>
                    <td class="px-4 py-3">
                        @if ($vehicle->status === 'active')
                            <span class="badge badge-success">{{ __('Active') }}</span>
                        @elseif ($vehicle->status === 'maintenance')
                            <span class="badge badge-warning">{{ __('In maintenance') }}</span>
                        @else
                            <span class="badge badge-neutral">{{ __('Inactive') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.transport.vehicles.edit', $vehicle) }}" class="link-action">{{ __('Edit') }}</a>
                            <x-admin.delete-button :action="route('admin.transport.vehicles.destroy', $vehicle)" what="{{ $vehicle->bus_no }}" :confirm="__('Remove this vehicle? Its routes stay, without a bus.')" />
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
