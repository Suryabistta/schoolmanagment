@extends('layouts.admin')

@php $editing = $year->exists; @endphp

@section('title', $editing ? 'Edit academic year' : 'Add an academic year')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Academic years', 'url' => route('admin.academic-years.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$year->name : 'Add an academic year'" description="Nepali schools usually run Baisakh to Chaitra. Dates can be entered in AD or BS." />

    <form method="POST" action="{{ $editing ? route('admin.academic-years.update', $year) : route('admin.academic-years.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="panel grid max-w-3xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <div class="sm:col-span-2">
                <x-admin.field name="name" label="Year (BS)" :value="$year->name" required maxlength="20" placeholder="e.g. 2083" help="Shown everywhere students, classes and results are listed." />
            </div>
            <x-admin.date-field name="starts_on" label="Starts on" :value="$year->starts_on" required />
            <x-admin.date-field name="ends_on" label="Ends on" :value="$year->ends_on" required />
            <div class="sm:col-span-2">
                <x-admin.checkbox name="is_current" label="This is the current academic year" :checked="$year->is_current" help="Any other year stops being current." />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.academic-years.index')" submit="Save year" />
    </form>
@endsection
