@extends('layouts.admin')

@php $editing = $program->exists; @endphp

@section('title', $editing ? __('Edit program') : __('Add a program'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Academic programs'), 'url' => route('admin.academic-programs.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit program') : __('Add a program')">
        @if ($editing)
            <x-admin.status-badge :model="$program" />
            @if ($program->isPublished())<a href="{{ route('academics.program', $program) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View on website') }}</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.academic-programs.update', $program) : route('admin.academic-programs.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="name" :label="__('Program name')" :value="$program->name" required maxlength="255" :placeholder="__('e.g. Primary level')" />
                <x-admin.field name="grade_range" :label="__('Grades')" :value="$program->grade_range" maxlength="60" :placeholder="__('e.g. Grades 1–5, or Nursery – UKG')"
                               :help="__('Write the grades exactly as your school offers them.')" />
                <x-admin.textarea name="summary" :label="__('Summary')" :value="$program->summary" rows="2" maxlength="500" :help="__('Shown on program cards.')" />
                <x-admin.rich-text name="description" :label="__('Full description')" :value="$program->description" :help="__('Curriculum, subjects, teaching approach, timings.')" />
                <x-admin.field name="slug" :label="__('Web address')" :value="$program->slug" :placeholder="__('generated from the name')" :help="__('The end of the link: :url', ['url' => url('/academics/programs').'/…'])" />
            </div>
            <div class="space-y-5">
                <div class="panel p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$program->status" />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="image" :label="__('Image')" :current="$program->image" :help="__('JPG, PNG or WebP, up to 4 MB.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.academic-programs.index')" :submit="__('Save program')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.academic-programs.destroy', $program)" :what="__('this program')" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
