@php($vehicle ??= null)
@extends('layouts.admin')

@section('title', $vehicle ? __('Edit vehicle') : __('Add Vehicle to Fleet'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Add Vehicle')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="__('Add Vehicle to Fleet')" :description="__('Register a new school bus or van with driver details.')">
        <a href="{{ route('admin.transport.index') }}" class="btn btn-secondary">{{ __('Back to Fleet') }}</a>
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
        <form method="POST" action="{{ $vehicle ? route('admin.transport.vehicles.update', $vehicle) : route('admin.transport.vehicles.store') }}" class="card p-6 space-y-4">
            @csrf
            @if ($vehicle) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="bus_no" class="form-label required">{{ __('Vehicle / Plate Number') }}</label>
                    <input type="text" name="bus_no" id="bus_no" value="{{ old('bus_no', $vehicle?->bus_no) }}" placeholder="{{ __('e.g. Ba 1 Ka 1234') }}" class="form-input w-full font-mono font-semibold" required>
                </div>
                <div>
                    <label for="model" class="form-label">{{ __('Make & Model') }}</label>
                    <input type="text" name="model" id="model" value="{{ old('model', $vehicle?->model) }}" placeholder="{{ __('e.g. Tata Starbus 32-seater') }}" class="form-input w-full">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="capacity" class="form-label required">{{ __('Passenger Capacity (Seats)') }}</label>
                    <input type="number" name="capacity" id="capacity" value="{{ old('capacity', $vehicle?->capacity ?? 32) }}" min="1" class="form-input w-full" required>
                </div>
                <div>
                    <label for="status" class="form-label required">{{ __('Operational Status') }}</label>
                    <select name="status" id="status" class="form-select w-full" required>
                        <option value="active" {{ old('status', $vehicle?->status) === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                        <option value="maintenance" {{ old('status', $vehicle?->status) === 'maintenance' ? 'selected' : '' }}>{{ __('In Maintenance') }}</option>
                        <option value="inactive" {{ old('status', $vehicle?->status) === 'inactive' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                    </select>
                </div>
            </div>

            <div class="border-t border-border pt-4">
                <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Driver & Helper Contact') }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="driver_name" class="form-label required">{{ __('Driver Full Name') }}</label>
                        <input type="text" name="driver_name" id="driver_name" value="{{ old('driver_name', $vehicle?->driver_name) }}" placeholder="{{ __('e.g. Ram Bahadur Thapa') }}" class="form-input w-full" required>
                    </div>
                    <div>
                        <label for="driver_phone" class="form-label required">{{ __('Driver Mobile Number') }}</label>
                        <input type="tel" name="driver_phone" id="driver_phone" value="{{ old('driver_phone', $vehicle?->driver_phone) }}" placeholder="{{ __('e.g. 98XXXXXXXX') }}" class="form-input w-full font-mono" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-3">
                    <div>
                        <label for="helper_name" class="form-label">{{ __('Helper Name (Optional)') }}</label>
                        <input type="text" name="helper_name" id="helper_name" value="{{ old('helper_name', $vehicle?->helper_name) }}" placeholder="{{ __('e.g. Hari Kumar') }}" class="form-input w-full">
                    </div>
                    <div>
                        <label for="helper_phone" class="form-label">{{ __('Helper Mobile (Optional)') }}</label>
                        <input type="tel" name="helper_phone" id="helper_phone" value="{{ old('helper_phone', $vehicle?->helper_phone) }}" placeholder="{{ __('e.g. 98XXXXXXXX') }}" class="form-input w-full font-mono">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.transport.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('Save Vehicle') }}</button>
            </div>
        </form>
    </div>
@endsection
