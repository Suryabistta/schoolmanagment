@extends('layouts.admin')

@php $editing = $class->exists; @endphp

@section('title', $editing ? 'Edit class' : 'Add a class')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Classes & sections', 'url' => route('admin.classes.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit '.$class->label() : 'Add a class'" :description="$editing ? null : 'Section A is created automatically.'" />

    <form method="POST" action="{{ $editing ? route('admin.classes.update', $class) : route('admin.classes.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="panel grid max-w-3xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <x-admin.field name="name" label="Class name" :value="$class->name" required maxlength="50" placeholder="e.g. Grade 5" />
            <x-admin.select name="stream" label="Stream (Grade 11–12)" :options="\App\Enums\Stream::options()" :value="$class->stream" placeholder="None" />
            <x-admin.field name="sort_order" type="number" label="Order" :value="$class->sort_order" min="0" max="999" help="Lower numbers come first. Promotion suggests the next class in this order." />
        </div>

        <x-admin.form-actions :cancel="route('admin.classes.index')" submit="Save class" />
    </form>
@endsection
