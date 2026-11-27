@extends('layouts.admin')

@section('title', __('Bus Fleet & Transport'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Bus Fleet & Transport')" :description="__('Manage school buses, drivers, transit routes, and student pickup locations.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.transport.routes') }}" class="btn btn-secondary">
                <x-heroicon-o-map-pin class="size-4 mr-1.5" />
                <span>{{ __('Routes & Stops') }}</span>
            </a>
            <a href="{{ route('admin.transport.assign') }}" class="btn btn-secondary">
                <x-heroicon-o-user-group class="size-4 mr-1.5" />
                <span>{{ __('Student Subscriptions') }}</span>
            </a>
            <a href="{{ route('admin.transport.vehicles.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Add Vehicle') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Fleet Vehicles') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_vehicles']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Active Routes') }}</p>
            <p class="text-2xl font-bold text-sky-600 mt-1">{{ number_format($stats['total_routes']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Pickup Stops') }}</p>
            <p class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($stats['total_stops']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-muted">{{ __('Bus Students') }}</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['assigned_students']) }}</p>
        </div>
    </div>

    <div class="card p-6">
        <h3 class="text-base font-semibold text-slate-800 mb-4">{{ __('School Bus Fleet') }}</h3>

        @if ($vehicles->isEmpty())
            <div class="text-center py-12 text-muted">
                <x-heroicon-o-truck class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No vehicles registered.') }}</p>
                <a href="{{ route('admin.transport.vehicles.create') }}" class="btn btn-primary mt-4">{{ __('Add First Vehicle') }}</a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-border bg-slate-50 text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="py-3 px-4">{{ __('Bus / Vehicle No') }}</th>
                            <th class="py-3 px-4">{{ __('Model & Capacity') }}</th>
                            <th class="py-3 px-4">{{ __('Driver Details') }}</th>
                            <th class="py-3 px-4">{{ __('Helper Details') }}</th>
                            <th class="py-3 px-4">{{ __('Assigned Routes') }}</th>
                            <th class="py-3 px-4">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($vehicles as $vehicle)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4 font-mono font-bold text-slate-800">
                                    {{ $vehicle->bus_no }}
                                </td>
                                <td class="py-3 px-4">
                                    <div>{{ $vehicle->model ?? __('Standard Bus') }}</div>
                                    <div class="text-xs text-muted">{{ trans_choice(':count Seat|:count Seats', $vehicle->capacity) }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800">{{ $vehicle->driver_name }}</div>
                                    <div class="text-xs font-mono text-muted">{{ $vehicle->driver_phone }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($vehicle->helper_name)
                                        <div class="font-medium text-slate-800">{{ $vehicle->helper_name }}</div>
                                        <div class="text-xs font-mono text-muted">{{ $vehicle->helper_phone }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ trans_choice(':count Route|:count Routes', $vehicle->routes_count) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    @if ($vehicle->status === 'active')
                                        <span class="badge bg-emerald-50 text-emerald-700">{{ __('Active') }}</span>
                                    @elseif ($vehicle->status === 'maintenance')
                                        <span class="badge bg-amber-50 text-amber-700">{{ __('In Maintenance') }}</span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-600">{{ __('Inactive') }}</span>
                                    @endif
                                    <div class="mt-2 flex gap-3">
                                        <a href="{{ route('admin.transport.vehicles.edit', $vehicle) }}" class="text-xs font-medium text-link hover:underline">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('admin.transport.vehicles.destroy', $vehicle) }}" class="inline" onsubmit="return confirm(@js(__('Remove this vehicle? Its routes stay, without a bus.')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Delete') }}</button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
