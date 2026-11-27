@extends('layouts.admin')

@php $editing = $class->exists; @endphp

@section('title', $editing ? __('Edit class') : __('Add a class'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Classes & sections'), 'url' => route('admin.classes.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit :name', ['name' => $class->label()]) : __('Add a class')" :description="$editing ? null : __('Section A is created automatically.')" />

    <form method="POST" action="{{ $editing ? route('admin.classes.update', $class) : route('admin.classes.store') }}" class="max-w-3xl" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <x-admin.field name="name" :label="__('Class name')" :value="$class->name" required maxlength="50" :placeholder="__('e.g. Grade 5')" />
            <x-admin.select name="stream" :label="__('Stream (Grade 11–12)')" :options="\App\Enums\Stream::options()" :value="$class->stream" :placeholder="__('None')" />
            <x-admin.field name="sort_order" type="number" :label="__('Order')" :value="$class->sort_order" min="0" max="999" :help="__('Lower numbers come first. Promotion suggests the next class in this order.')" />
        </div>

        <x-admin.form-actions :cancel="route('admin.classes.index')" :submit="__('Save class')" />
    </form>
@endsection
