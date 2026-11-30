@extends('layouts.admin')

@php $editing = $year->exists; @endphp

@section('title', $editing ? __('Edit academic year') : __('Add an academic year'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Academic years'), 'url' => route('admin.academic-years.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $year->name]) : __('Add an academic year')" :description="__('Nepali schools usually run Baisakh to Chaitra. Dates can be entered in AD or BS.')" />

    <form method="POST" action="{{ $editing ? route('admin.academic-years.update', $year) : route('admin.academic-years.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div class="sm:col-span-2">
                <x-admin.field name="name" :label="__('Year (BS)')" :value="$year->name" required maxlength="20" :placeholder="__('e.g. 2083')" :help="__('Shown everywhere students, classes and results are listed.')" />
            </div>
            <x-admin.date-field name="starts_on" :label="__('Starts on')" :value="$year->starts_on" required />
            <x-admin.date-field name="ends_on" :label="__('Ends on')" :value="$year->ends_on" required />
            <div class="sm:col-span-2">
                <x-admin.checkbox name="is_current" :label="__('This is the current academic year')" :checked="$year->is_current" :help="__('Any other year stops being current.')" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.academic-years.index')" :submit="__('Save year')" />
    </form>
@endsection
