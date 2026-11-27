@php($vehicle ??= null)
@extends('layouts.admin')

@section('title', $vehicle ? __('Edit vehicle') : __('Add vehicle'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => $vehicle ? $vehicle->bus_no : __('Add vehicle')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="$vehicle ? __('Edit :name', ['name' => $vehicle->bus_no]) : __('Add vehicle')" />

    <form method="POST" action="{{ $vehicle ? route('admin.transport.vehicles.update', $vehicle) : route('admin.transport.vehicles.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($vehicle) @method('PUT') @endif

        <div class="card divide-y divide-line-soft">
            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <x-admin.field name="bus_no" id="bus_no" :label="__('Vehicle / plate number')" :value="$vehicle?->bus_no" required :placeholder="__('e.g. Ba 1 Ka 1234')" />
                <x-admin.field name="model" id="model" :label="__('Make and model')" :value="$vehicle?->model" :placeholder="__('e.g. Tata Starbus 32-seater')" />
                <x-admin.field name="capacity" id="capacity" type="number" min="1" :label="__('Seats')" :value="$vehicle?->capacity ?? 32" required />
                <x-admin.select name="status" :label="__('Status')" :value="$vehicle?->status" required
                    :options="['active' => __('Active'), 'maintenance' => __('In maintenance'), 'inactive' => __('Inactive')]" />
            </div>

            <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <div class="sm:col-span-2">
                    <h2 class="form-section-title">{{ __('Driver and helper') }}</h2>
                    <p class="form-section-help">{{ __('Parents see these names and numbers in the app.') }}</p>
                </div>
                <x-admin.field name="driver_name" id="driver_name" :label="__('Driver name')" :value="$vehicle?->driver_name" required :placeholder="__('e.g. Ram Bahadur Thapa')" />
                <x-admin.field name="driver_phone" id="driver_phone" type="tel" :label="__('Driver mobile')" :value="$vehicle?->driver_phone" required :placeholder="__('e.g. 98XXXXXXXX')" class="tabular-nums" />
                <x-admin.field name="helper_name" id="helper_name" :label="__('Helper name')" :value="$vehicle?->helper_name" :placeholder="__('e.g. Hari Kumar')" />
                <x-admin.field name="helper_phone" id="helper_phone" type="tel" :label="__('Helper mobile')" :value="$vehicle?->helper_phone" :placeholder="__('e.g. 98XXXXXXXX')" class="tabular-nums" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.transport.index')" :submit="$vehicle ? __('Save changes') : __('Save vehicle')" />
    </form>
@endsection
