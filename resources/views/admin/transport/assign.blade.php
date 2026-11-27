@extends('layouts.admin')

@section('title', __('Student Bus Subscriptions'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Student Subscriptions')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Student Bus Subscriptions')" :description="__('Assign students to transport routes and pickup stops for daily bus transit.')">
        <a href="{{ route('admin.transport.index') }}" class="btn btn-secondary">{{ __('Back to Fleet') }}</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Assign Student to Bus') }}</h3>

            <form method="POST" action="{{ route('admin.transport.assign.store') }}" class="space-y-4" x-data="{
                routes: {{ Js::from($routes) }},
                selectedRouteId: @js((string) old('transport_route_id', '')),
                get stops() {
                    let r = this.routes.find(x => x.id == this.selectedRouteId);
                    return r ? r.pickup_points : [];
                }
            }">
                @csrf

                <x-admin.student-picker name="student_id" for="transport" :label="__('Student')" required />

                <div>
                    <label for="transport_route_id" class="form-label required">{{ __('Select Route') }}</label>
                    <select name="transport_route_id" id="transport_route_id" x-model="selectedRouteId" class="form-select w-full" required>
                        <option value="">{{ __('-- Choose Route --') }}</option>
                        <template x-for="r in routes" :key="r.id">
                            <option :value="r.id" x-text="r.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="pickup_point_id" class="form-label required">{{ __('Pickup Stop') }}</label>
                    <select name="pickup_point_id" id="pickup_point_id" class="form-select w-full" required :disabled="!selectedRouteId">
                        <option value="">{{ __('-- Choose Stop --') }}</option>
                        <template x-for="s in stops" :key="s.id">
                            <option :value="s.id" x-text="s.stop_name + ' (' + s.fare + @js(__('/mo')) + ')'"></option>
                        </template>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-full mt-2">
                    {{ __('Confirm Bus Subscription') }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 card p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Active Bus Subscriptions') }}</h3>

            <x-admin.filters :search="$search" :placeholder="__('Search student name or admission no.')">
                <label for="filter-route" class="sr-only">{{ __('Route') }}</label>
                <select id="filter-route" name="route" class="form-select w-auto">
                    <option value="">{{ __('All routes') }}</option>
                    @foreach ($routeOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) request('route') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-admin.filters>

            @if ($assignments->isEmpty())
                <div class="text-center py-12 text-muted">
                    <x-heroicon-o-user-group class="size-12 mx-auto text-slate-300 mb-3" aria-hidden="true" />
                    <p class="font-medium text-slate-700">{{ request()->hasAny(['q', 'route']) ? __('No students match these filters.') : __('No students currently assigned to school bus routes.') }}</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                                <th class="py-3 px-4">{{ __('Student') }}</th>
                                <th class="py-3 px-4">{{ __('Route') }}</th>
                                <th class="py-3 px-4">{{ __('Pickup Stop') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('Monthly Bus Fee') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($assignments as $a)
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-slate-800">{{ $a->student?->fullName() }}</div>
                                        <div class="text-xs text-muted">{{ $a->student?->admission_no }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-xs font-medium text-slate-700">
                                        {{ $a->route?->name ?? '—' }}
                                    </td>
                                    <td class="py-3 px-4 text-xs text-slate-600">
                                        {{ $a->pickupPoint?->stop_name ?? '—' }}
                                        <div class="text-2xs text-muted">{{ __('Time: :time', ['time' => $a->pickupPoint?->pickup_time ?? __('N/A')]) }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-semibold text-slate-800">
                                        {{ \App\Services\Fees\Money::rupees($a->pickupPoint?->monthly_fare) }}
                                        <div><form method="POST" action="{{ route('admin.transport.assign.destroy', $a) }}" class="inline" onsubmit="return confirm(@js(__('Take this student off the bus?')))">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">{{ __('Remove') }}</button></form></div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
