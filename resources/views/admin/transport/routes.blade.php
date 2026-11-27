@extends('layouts.admin')

@section('title', __('Routes & stops'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Routes & stops')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Routes & stops')" :description="__('Each route with its pickup stops, times and monthly fares.')">
        <a href="{{ route('admin.transport.routes.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add route') }}</a>
    </x-admin.page-header>

    @forelse ($routes as $route)
        <section @class(['mb-8' => ! $loop->last]) aria-labelledby="route-{{ $route->id }}">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                <div class="min-w-0">
                    <h2 id="route-{{ $route->id }}" class="card-title">{{ $route->name }}</h2>
                    <p class="mt-0.5 text-sm text-muted">
                        {{ $route->start_point }} → {{ $route->end_point }}
                        @if ($route->vehicle)
                            · {{ __('Bus: :number (:driver)', ['number' => $route->vehicle->bus_no, 'driver' => $route->vehicle->driver_name]) }}
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="badge badge-info">{{ trans_choice(':count student|:count students', $route->student_transports_count) }}</span>
                    <a href="{{ route('admin.transport.routes.edit', $route) }}" class="link-action">{{ __('Edit') }}</a>
                    <x-admin.delete-button :action="route('admin.transport.routes.destroy', $route)" what="“{{ $route->name }}”" :confirm="__('Delete this route and its stops?')" />
                </div>
            </div>

            <x-admin.table>
                <x-slot:head>
                    <tr>
                        <th class="w-[34%] px-4 py-3 font-medium">{{ __('Stop') }}</th>
                        <th class="w-[18%] px-4 py-3 font-medium">{{ __('Morning pickup') }}</th>
                        <th class="w-[18%] px-4 py-3 font-medium">{{ __('Evening drop') }}</th>
                        <th class="w-[18%] px-4 py-3 text-right font-medium">{{ __('Monthly fare') }}</th>
                        <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </x-slot:head>
                @forelse ($route->pickupPoints as $stop)
                    <tr>
                        <td class="px-4 py-3 font-medium text-ink">{{ $stop->stop_name }}</td>
                        <td class="px-4 py-3 text-muted tabular-nums">{{ $stop->pickup_time ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted tabular-nums">{{ $stop->drop_time ?? '—' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ \App\Services\Fees\Money::rupees($stop->monthly_fare) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-3">
                                <x-admin.delete-button :action="route('admin.transport.routes.stops.destroy', [$route, $stop])" :label="__('Remove')" what="“{{ $stop->stop_name }}”" :confirm="__('Remove this stop?')" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-3 text-sm text-muted">{{ __('No pickup stops configured for this route yet.') }}</td>
                    </tr>
                @endforelse
                <tr class="bg-slate-50/60">
                    <td colspan="5" class="px-4 py-4">
                        <form method="POST" action="{{ route('admin.transport.routes.stops.store', $route) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="w-full sm:w-auto sm:min-w-56 sm:flex-1">
                                <label for="stop-name-{{ $route->id }}" class="form-label">{{ __('New stop') }}</label>
                                <input id="stop-name-{{ $route->id }}" type="text" name="stop_name" maxlength="100" placeholder="{{ __('e.g. Satdobato Chowk') }}" class="form-input" required>
                            </div>
                            <div class="w-[calc(50%-0.375rem)] sm:w-36">
                                <label for="stop-time-{{ $route->id }}" class="form-label">{{ __('Pickup time') }}</label>
                                <input id="stop-time-{{ $route->id }}" type="text" name="pickup_time" maxlength="20" placeholder="07:45 AM" class="form-input tabular-nums">
                            </div>
                            <div class="w-[calc(50%-0.375rem)] sm:w-40">
                                <label for="stop-fare-{{ $route->id }}" class="form-label">{{ __('Monthly fare (NPR)') }}</label>
                                <input id="stop-fare-{{ $route->id }}" type="number" step="0.01" min="0" name="monthly_fare" placeholder="1500" class="form-input tabular-nums" required>
                            </div>
                            <button type="submit" class="btn btn-secondary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add stop') }}</button>
                        </form>
                    </td>
                </tr>
            </x-admin.table>
        </section>
    @empty
        <x-admin.empty :title="__('No routes yet')" icon="map-pin" :action="route('admin.transport.routes.create')" :action-label="__('Add a route')">{{ __('Add a route, then its pickup stops with times and monthly fares.') }}</x-admin.empty>
    @endforelse
@endsection
