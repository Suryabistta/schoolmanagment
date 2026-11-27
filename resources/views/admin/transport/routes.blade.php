@extends('layouts.admin')

@section('title', __('Bus Routes & Pickup Stops'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Routes & Stops')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Bus Routes & Pickup Stops')" :description="__('Configure routes, intermediate pickup stops, and monthly transit fares.')">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.transport.index') }}" class="btn btn-secondary">{{ __('Back to Fleet') }}</a>
            <a href="{{ route('admin.transport.routes.create') }}" class="btn btn-primary">
                <x-heroicon-o-plus class="size-4 mr-1.5" />
                <span>{{ __('Create Route') }}</span>
            </a>
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="space-y-6">
        @forelse ($routes as $route)
            <div class="card p-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 border-b border-border pb-4 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">{{ $route->name }}
                            <a href="{{ route('admin.transport.routes.edit', $route) }}" class="ml-2 text-xs font-medium text-link hover:underline">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('admin.transport.routes.destroy', $route) }}" class="inline" onsubmit="return confirm(@js(__('Delete this route and its stops?')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Delete') }}</button></form>
                        </h3>
                        <p class="text-xs text-muted mt-0.5">
                            <span class="font-medium text-slate-700">{{ $route->start_point }}</span>
                            <span class="mx-1">→</span>
                            <span class="font-medium text-slate-700">{{ $route->end_point }}</span>
                            @if ($route->vehicle)
                                <span class="ml-2 font-mono bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-xs">{{ __('Bus: :number (:driver)', ['number' => $route->vehicle->bus_no, 'driver' => $route->vehicle->driver_name]) }}</span>
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700">
                        {{ trans_choice(':count Student Subscribed|:count Students Subscribed', $route->student_transports_count) }}
                    </span>
                </div>

                <div>
                    <h4 class="text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">{{ __('Stops Along This Route') }}</h4>

                    @if ($route->pickupPoints->isEmpty())
                        <p class="text-xs text-muted italic">{{ __('No pickup stops configured for this route yet.') }}</p>
                    @else
                        <div class="overflow-x-auto mb-4">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 text-muted uppercase border-b border-border">
                                        <th class="py-2 px-3">{{ __('Stop Name') }}</th>
                                        <th class="py-2 px-3">{{ __('Morning Pickup') }}</th>
                                        <th class="py-2 px-3">{{ __('Evening Drop') }}</th>
                                        <th class="py-2 px-3 text-right">{{ __('Monthly Fare (NPR)') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @foreach ($route->pickupPoints as $stop)
                                        <tr>
                                            <td class="py-2 px-3 font-medium text-slate-800">{{ $stop->stop_name }}</td>
                                            <td class="py-2 px-3 font-mono text-slate-600">{{ $stop->pickup_time ?? '—' }}</td>
                                            <td class="py-2 px-3 font-mono text-slate-600">{{ $stop->drop_time ?? '—' }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-semibold text-slate-800">
                                                {{ \App\Services\Fees\Money::rupees($stop->monthly_fare) }}
                                                <form method="POST" action="{{ route('admin.transport.routes.stops.destroy', [$route, $stop]) }}" class="inline" onsubmit="return confirm(@js(__('Remove this stop?')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Remove') }}</button></form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.transport.routes.stops.store', $route) }}" class="bg-slate-50 p-3 rounded-lg border border-border grid grid-cols-1 sm:grid-cols-5 gap-2 items-end">
                        @csrf
                        <div class="sm:col-span-2">
                            <label for="stop-name-{{ $route->id }}" class="block text-2xs font-semibold text-slate-700 mb-1">{{ __('Add Stop Name') }}</label>
                            <input id="stop-name-{{ $route->id }}" type="text" name="stop_name" placeholder="{{ __('e.g. Satdobato Chowk') }}" class="form-input w-full text-xs" required>
                        </div>
                        <div>
                            <label for="stop-time-{{ $route->id }}" class="block text-2xs font-semibold text-slate-700 mb-1">{{ __('Pickup Time') }}</label>
                            <input id="stop-time-{{ $route->id }}" type="text" name="pickup_time" placeholder="07:45 AM" class="form-input w-full text-xs">
                        </div>
                        <div>
                            <label for="stop-fare-{{ $route->id }}" class="block text-2xs font-semibold text-slate-700 mb-1">{{ __('Monthly Fare (NPR)') }}</label>
                            <input id="stop-fare-{{ $route->id }}" type="number" step="0.01" min="0" name="monthly_fare" placeholder="1500" class="form-input w-full text-xs font-mono" required>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-secondary btn-sm w-full">
                                + {{ __('Add Stop') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="card p-12 text-center text-muted">
                <x-heroicon-o-map-pin class="size-12 mx-auto text-slate-300 mb-3" />
                <p class="font-medium text-slate-700">{{ __('No transit routes created yet.') }}</p>
                <a href="{{ route('admin.transport.routes.create') }}" class="btn btn-primary mt-4">{{ __('Create First Route') }}</a>
            </div>
        @endforelse
    </div>
@endsection
