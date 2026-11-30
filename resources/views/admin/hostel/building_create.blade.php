@php($building ??= null)
@extends('layouts.admin')

@section('title', $building ? __('Edit hostel') : __('Add building'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Hostel'), 'url' => route('admin.hostel.index')],
        ['label' => $building ? $building->name : __('Add building')]
    ]" />
@endsection

@section('content')
    <x-admin.page-header :title="$building ? __('Edit :name', ['name' => $building->name]) : __('Add building')"
        :description="$building ? null : __('Add the rooms and beds after saving the building.')" />

    <form method="POST" action="{{ $building ? route('admin.hostel.buildings.update', $building) : route('admin.hostel.buildings.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($building) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <x-admin.field name="name" id="name" :label="__('Building name')" :value="$building?->name" required :placeholder="__('e.g. Sagarmatha Boys Hostel')" />
            <x-admin.select name="type" :label="__('Type')" :value="$building?->type" required
                :options="['boys' => __('Boys Hostel'), 'girls' => __('Girls Hostel'), 'co-ed' => __('Co-Ed')]" />
            <x-admin.field name="warden_name" id="warden_name" :label="__('Warden name')" :value="$building?->warden_name" required :placeholder="__('e.g. Rajan Gurung')" />
            <x-admin.field name="warden_phone" id="warden_phone" type="tel" :label="__('Warden phone')" :value="$building?->warden_phone" required :placeholder="__('e.g. 98XXXXXXXX')" class="tabular-nums" />
            <div class="sm:col-span-2">
                <x-admin.field name="address" id="address" :label="__('Location')" :value="$building?->address" :placeholder="__('e.g. North Campus, Block B')" :help="__('Leave blank if the hostel is on the campus.')" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.hostel.index')" :submit="$building ? __('Save changes') : __('Save building')" />
    </form>
@endsection
