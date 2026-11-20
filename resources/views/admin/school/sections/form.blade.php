@extends('layouts.admin')

@php $editing = $section->exists; @endphp

@section('title', $editing ? 'Edit section' : 'Add a section')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Classes & sections', 'url' => route('admin.classes.index')], ['label' => $class->label()], ['label' => $editing ? 'Section '.$section->name : 'New section']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? $class->label().' – Section '.$section->name : 'Add a section to '.$class->label()" />

    <form method="POST" action="{{ $editing ? route('admin.sections.update', $section) : route('admin.sections.store', $class) }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="panel grid max-w-3xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
            <x-admin.field name="name" label="Section name" :value="$section->name" required maxlength="20" placeholder="e.g. A" />
            <x-admin.field name="capacity" type="number" label="Capacity" :value="$section->capacity" min="1" max="500" help="Optional. Shown next to the student count." />
            @if ($staff)
                <div class="sm:col-span-2">
                    <x-admin.select name="class_teacher_id" label="Class teacher" :options="$staff" :value="$section->class_teacher_id" placeholder="None" help="If the staff record is linked to a teacher account, that teacher can see this section's students." />
                </div>
            @endif
        </div>

        <x-admin.form-actions :cancel="route('admin.classes.index')" submit="Save section">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.sections.destroy', $section)" what="section {{ $section->name }}" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
