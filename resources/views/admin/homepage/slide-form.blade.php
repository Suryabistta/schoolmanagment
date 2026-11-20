@extends('layouts.admin')

@php $editing = $slide->exists; @endphp

@section('title', $editing ? 'Edit banner slide' : 'Add a banner slide')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Homepage', 'url' => route('admin.homepage.index')], ['label' => $editing ? 'Edit slide' : 'New slide']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit banner slide' : 'Add a banner slide'" />

    <form method="POST" action="{{ $editing ? route('admin.homepage.slides.update', $slide) : route('admin.homepage.slides.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="heading" label="Headline" :value="$slide->heading" required maxlength="255" />
                <x-admin.textarea name="description" label="Short description" :value="$slide->description" rows="2" maxlength="500" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.field name="primary_label" label="Main button text" :value="$slide->primary_label" maxlength="50" placeholder="Apply now" />
                    <x-admin.field name="primary_url" label="Main button link" :value="$slide->primary_url" maxlength="500" placeholder="/admissions" />
                    <x-admin.field name="secondary_label" label="Second button text" :value="$slide->secondary_label" maxlength="50" placeholder="Learn more" />
                    <x-admin.field name="secondary_url" label="Second button link" :value="$slide->secondary_url" maxlength="500" placeholder="/about" />
                </div>
                <p class="form-help">Links can be a page on this site starting with "/" (such as /admissions) or a full address starting with https://. Leave both empty for the default buttons.</p>
            </div>
            <div class="panel space-y-5 p-5">
                <x-admin.image-field name="image" label="Banner photo" :current="$slide->image"
                                     help="A wide, high-quality photo, at least 1920 px wide. JPG, PNG or WebP, up to 6 MB. Text sits on the left, so keep the main subject to the right." />
                <x-admin.checkbox name="is_active" label="Show this slide" :checked="$slide->is_active" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.homepage.index')" submit="Save slide" />
    </form>
@endsection
