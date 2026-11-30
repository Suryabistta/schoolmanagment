@extends('layouts.admin')

@section('title', __('Student subscriptions'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Student subscriptions')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Student subscriptions')" :description="__('Students who take the school bus, with their route, stop and monthly fare.')" />

    <form method="POST" action="{{ route('admin.transport.assign.store') }}" class="card mb-6 p-5" x-data="{
        routes: {{ Js::from($routes) }},
        selectedRouteId: @js((string) old('transport_route_id', '')),
        get stops() {
            let r = this.routes.find(x => x.id == this.selectedRouteId);
            return r ? r.pickup_points : [];
        }
    }">
        @csrf
        <h2 class="card-title">{{ __('Put a student on the bus') }}</h2>
        <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)]">
            <div class="md:col-span-2 xl:col-span-1">
                <x-admin.student-picker name="student_id" for="transport" :label="__('Student')" required />
            </div>
            <div>
                <label for="transport_route_id" class="form-label required">{{ __('Route') }}</label>
                <select name="transport_route_id" id="transport_route_id" x-model="selectedRouteId" class="form-select w-full" required @error('transport_route_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Choose a route') }}</option>
                    <template x-for="r in routes" :key="r.id">
                        <option :value="r.id" x-text="r.name"></option>
                    </template>
                </select>
                @error('transport_route_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="pickup_point_id" class="form-label required">{{ __('Pickup stop') }}</label>
                <select name="pickup_point_id" id="pickup_point_id" class="form-select w-full" required :disabled="!selectedRouteId" @error('pickup_point_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Choose a stop') }}</option>
                    <template x-for="s in stops" :key="s.id">
                        <option :value="s.id" x-text="s.stop_name + ' (' + s.fare + @js(__('/mo')) + ')'"></option>
                    </template>
                </select>
                @error('pickup_point_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="mt-5">
            <button type="submit" class="btn btn-primary">{{ __('Add to the bus') }}</button>
        </div>
    </form>

    <x-admin.filters :search="$search" :placeholder="__('Name or admission no.')">
        <label for="filter-route" class="sr-only">{{ __('Route') }}</label>
        <select id="filter-route" name="route" class="form-select">
            <option value="">{{ __('All routes') }}</option>
            @foreach ($routeOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) request('route') === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
    </x-admin.filters>

    @if ($assignments->isEmpty())
        @if (request()->hasAny(['q', 'route']))
            <x-admin.empty :title="__('No students match these filters.')" icon="user-group" />
        @else
            <x-admin.empty :title="__('No students on the bus yet')" icon="user-group">{{ __('Use the form above to put a student on a route and stop.') }}</x-admin.empty>
        @endif
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Student') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Route') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Pickup stop') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Monthly fare') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($assignments as $a)
                <tr>
                    <td class="px-4 py-3">
                        <span class="block font-medium text-ink">{{ $a->student?->fullName() }}</span>
                        <span class="block text-xs text-muted">{{ $a->student?->admission_no }}</span>
                    </td>
                    <td class="px-4 py-3 text-ink">{{ $a->route?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="block text-ink">{{ $a->pickupPoint?->stop_name ?? '—' }}</span>
                        @if ($a->pickupPoint?->pickup_time)
                            <span class="block text-xs text-muted tabular-nums">{{ __('Time: :time', ['time' => $a->pickupPoint->pickup_time]) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ \App\Services\Fees\Money::rupees($a->pickupPoint?->monthly_fare) }}</td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-3">
                            <form method="POST" action="{{ route('admin.transport.assign.destroy', $a) }}" data-confirm="{{ __('Take this student off the bus?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-action text-red-700">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-admin.table>

        <div class="mt-6">{{ $assignments->links() }}</div>
    @endif
@endsection
