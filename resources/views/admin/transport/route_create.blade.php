@php($route ??= null)
@extends('layouts.admin')

@section('title', $route ? __('Edit route') : __('Add route'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Transport'), 'url' => route('admin.transport.index')],
        ['label' => __('Routes & stops'), 'url' => route('admin.transport.routes')],
        ['label' => $route ? $route->name : __('Add route')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="$route ? __('Edit :name', ['name' => $route->name]) : __('Add route')"
        :description="$route ? null : __('Add the pickup stops on the next page, under the route.')" />

    <form method="POST" action="{{ $route ? route('admin.transport.routes.update', $route) : route('admin.transport.routes.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($route) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div class="sm:col-span-2">
                <x-admin.field name="name" id="name" :label="__('Route name')" :value="$route?->name" required :placeholder="__('e.g. Route 1 - Koteshwor / Gwarko Express')" />
            </div>
            <x-admin.field name="start_point" id="start_point" :label="__('Starts at')" :value="$route?->start_point" required :placeholder="__('e.g. Jadibuti Chowk')" />
            <x-admin.field name="end_point" id="end_point" :label="__('Ends at')" :value="$route?->end_point ?? 'School Campus'" required />
            <div class="sm:col-span-2">
                <x-admin.select name="vehicle_id" :label="__('Bus')" :value="$route?->vehicle_id" :placeholder="__('No bus yet')"
                    :options="$vehicles->mapWithKeys(fn ($v) => [$v->id => __('Bus :number (:driver - :seats seats)', ['number' => $v->bus_no, 'driver' => $v->driver_name, 'seats' => $v->capacity])])->all()"
                    :help="$route ? null : __('Only vehicles marked Active are listed.')" />
            </div>
            <div class="sm:col-span-2">
                <x-admin.textarea name="description" :label="__('Notes')" :value="$route?->description" rows="2" :placeholder="__('Morning pickup starts at 07:00 AM...')" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.transport.routes')" :submit="$route ? __('Save changes') : __('Save route')" />
    </form>
@endsection
