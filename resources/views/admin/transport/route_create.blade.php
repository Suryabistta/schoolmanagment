@php($route ??= null)
@extends('layouts.admin')

@section('title', $route ? __('Edit route') : __('Create Transport Route'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Routes'), 'url' => route('admin.transport.routes')],
        ['label' => __('Create Route')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Create Transport Route')" :description="__('Establish a new school bus transit route.')">
        <a href="{{ route('admin.transport.routes') }}" class="btn btn-secondary">{{ __('Back to Routes') }}</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">{{ __('Please fix the following errors:') }}</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-2xl">
        <form method="POST" action="{{ $route ? route('admin.transport.routes.update', $route) : route('admin.transport.routes.store') }}" class="card p-6 space-y-4">
            @csrf
            @if ($route) @method('PUT') @endif

            <div>
                <label for="name" class="form-label required">{{ __('Route Name / Identifier') }}</label>
                <input type="text" name="name" id="name" value="{{ old('name', $route?->name) }}" placeholder="{{ __('e.g. Route 1 - Koteshwor / Gwarko Express') }}" class="form-input w-full font-semibold" required>
            </div>

            <div>
                <label for="vehicle_id" class="form-label">{{ __('Assign Bus / Vehicle (Optional)') }}</label>
                <select name="vehicle_id" id="vehicle_id" class="form-select w-full">
                    <option value="">{{ __('-- No vehicle assigned yet --') }}</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}" {{ old('vehicle_id', $route?->vehicle_id) == $v->id ? 'selected' : '' }}>
                            {{ __('Bus :number (:driver - :seats seats)', ['number' => $v->bus_no, 'driver' => $v->driver_name, 'seats' => $v->capacity]) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_point" class="form-label required">{{ __('Start Location') }}</label>
                    <input type="text" name="start_point" id="start_point" value="{{ old('start_point', $route?->start_point) }}" placeholder="{{ __('e.g. Jadibuti Chowk') }}" class="form-input w-full" required>
                </div>
                <div>
                    <label for="end_point" class="form-label required">{{ __('End Location (Destination)') }}</label>
                    <input type="text" name="end_point" id="end_point" value="{{ old('end_point', $route?->end_point ?? 'School Campus') }}" class="form-input w-full" required>
                </div>
            </div>

            <div>
                <label for="description" class="form-label">{{ __('Route Notes / Description') }}</label>
                <textarea name="description" id="description" rows="2" class="form-input w-full" placeholder="{{ __('Morning pickup starts at 07:00 AM...') }}">{{ old('description', $route?->description) }}</textarea>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.transport.routes') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Create Route') }}</button>
            </div>
        </form>
    </div>
@endsection
