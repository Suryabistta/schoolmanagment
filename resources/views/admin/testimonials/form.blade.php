@extends('layouts.admin')

@php $editing = $testimonial->exists; @endphp

@section('title', $editing ? __('Edit testimonial') : __('Add a testimonial'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Testimonials'), 'url' => route('admin.testimonials.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit testimonial') : __('Add a testimonial')" />

    <form method="POST" action="{{ $editing ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="name" :label="__('Name')" :value="$testimonial->name" required maxlength="150" />
                    <x-admin.field name="relationship" :label="__('Relationship to the school')" :value="$testimonial->relationship" maxlength="150" :placeholder="__('e.g. Parent of a Grade 7 student')" />
                </div>
                <x-admin.textarea name="body" :label="__('Testimonial')" :value="$testimonial->body" rows="5" maxlength="1000" required :help="__('Up to 1,000 characters.')" />
            </div>
            <div class="space-y-5">
                <div class="panel p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Waiting for approval (not visible)'), 'published' => __('Approved (shown on website)')]" :value="$testimonial->status" />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="photo" :label="__('Photo')" :current="$testimonial->photo" :help="__('Only upload a photo with the person\'s permission. JPG, PNG or WebP, up to 4 MB.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.testimonials.index')" :submit="__('Save testimonial')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.testimonials.destroy', $testimonial)" :what="__('this testimonial')" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
