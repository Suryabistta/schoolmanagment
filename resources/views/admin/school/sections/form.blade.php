@extends('layouts.admin')

@php $editing = $section->exists; @endphp

@section('title', $editing ? __('Edit section') : __('Add a section'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Classes & sections'), 'url' => route('admin.classes.index')], ['label' => $class->label()], ['label' => $editing ? __('Section :name', ['name' => $section->name]) : __('New section')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __(':class – Section :name', ['class' => $class->label(), 'name' => $section->name]) : __('Add a section to :class', ['class' => $class->label()])" />

    <form method="POST" action="{{ $editing ? route('admin.sections.update', $section) : route('admin.sections.store', $class) }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="panel grid grid-cols-1 max-w-3xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <x-admin.field name="name" :label="__('Section name')" :value="$section->name" required maxlength="20" :placeholder="__('e.g. A')" />
            <x-admin.field name="capacity" type="number" :label="__('Capacity')" :value="$section->capacity" min="1" max="500" :help="__('Optional. Shown next to the student count.')" />
            @if ($staff)
                <div class="sm:col-span-2">
                    <x-admin.select name="class_teacher_id" :label="__('Class teacher')" :options="$staff" :value="$section->class_teacher_id" :placeholder="__('None')" :help="__('If the staff record is linked to a teacher account, that teacher can see this section\'s students.')" />
                </div>
            @endif
        </div>

        <x-admin.form-actions :cancel="route('admin.classes.index')" :submit="__('Save section')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.sections.destroy', $section)" :what="__('section :name', ['name' => $section->name])" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
