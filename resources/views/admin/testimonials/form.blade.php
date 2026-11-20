@extends('layouts.admin')

@php $editing = $testimonial->exists; @endphp

@section('title', $editing ? 'Edit testimonial' : 'Add a testimonial')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Testimonials', 'url' => route('admin.testimonials.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit testimonial' : 'Add a testimonial'" />

    <form method="POST" action="{{ $editing ? route('admin.testimonials.update', $testimonial) : route('admin.testimonials.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.field name="name" label="Name" :value="$testimonial->name" required maxlength="150" />
                    <x-admin.field name="relationship" label="Relationship to the school" :value="$testimonial->relationship" maxlength="150" placeholder="e.g. Parent of a Grade 7 student" />
                </div>
                <x-admin.textarea name="body" label="Testimonial" :value="$testimonial->body" rows="5" maxlength="1000" required help="Up to 1,000 characters." />
            </div>
            <div class="space-y-5">
                <div class="panel p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Waiting for approval (not visible)', 'published' => 'Approved (shown on website)']" :value="$testimonial->status" />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="photo" label="Photo" :current="$testimonial->photo" help="Only upload a photo with the person's permission. JPG, PNG or WebP, up to 4 MB." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.testimonials.index')" submit="Save testimonial">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.testimonials.destroy', $testimonial)" what="this testimonial" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
