@extends('layouts.admin')

@php $editing = $slide->exists; @endphp

@section('title', $editing ? __('Edit banner slide') : __('Add a banner slide'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Homepage'), 'url' => route('admin.homepage.index')], ['label' => $editing ? __('Edit slide') : __('New slide')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit banner slide') : __('Add a banner slide')" />

    <form method="POST" action="{{ $editing ? route('admin.homepage.slides.update', $slide) : route('admin.homepage.slides.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="heading" :label="__('Headline')" :value="$slide->heading" required maxlength="255" />
                <x-admin.textarea name="description" :label="__('Short description')" :value="$slide->description" rows="2" maxlength="500" />
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.field name="primary_label" :label="__('Main button text')" :value="$slide->primary_label" maxlength="50" :placeholder="__('Apply now')" />
                    <x-admin.field name="primary_url" :label="__('Main button link')" :value="$slide->primary_url" maxlength="500" placeholder="/admissions" />
                    <x-admin.field name="secondary_label" :label="__('Second button text')" :value="$slide->secondary_label" maxlength="50" :placeholder="__('Learn more')" />
                    <x-admin.field name="secondary_url" :label="__('Second button link')" :value="$slide->secondary_url" maxlength="500" placeholder="/about" />
                </div>
                <details class="rounded-(--radius-control) border border-line p-4" @if ($slide->translations) open @endif>
                    <summary class="cursor-pointer text-sm font-medium text-ink">{{ __('नेपाली (Nepali version, optional)') }}</summary>
                    <p class="form-help mt-1">{{ __('Shown when visitors choose नेपाली. Leave empty to show the English text.') }}</p>
                    <div class="mt-4 space-y-4" lang="ne">
                        <x-admin.field name="translations[ne][heading]" id="f-ne-heading" :label="__('Headline (नेपाली)')" :value="$slide->translations['ne']['heading'] ?? null" maxlength="255" />
                        <x-admin.textarea name="translations[ne][description]" id="f-ne-description" :label="__('Short description (नेपाली)')" :value="$slide->translations['ne']['description'] ?? null" rows="2" maxlength="500" />
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-admin.field name="translations[ne][primary_label]" id="f-ne-primary" :label="__('Main button text (नेपाली)')" :value="$slide->translations['ne']['primary_label'] ?? null" maxlength="50" />
                            <x-admin.field name="translations[ne][secondary_label]" id="f-ne-secondary" :label="__('Second button text (नेपाली)')" :value="$slide->translations['ne']['secondary_label'] ?? null" maxlength="50" />
                        </div>
                    </div>
                </details>
                <p class="form-help">{{ __('Links can be a page on this site starting with "/" (such as /admissions) or a full address starting with https://. Leave both empty for the default buttons.') }}</p>
            </div>
            <div class="panel space-y-5 p-5">
                <x-admin.image-field name="image" :label="__('Banner photo')" :current="$slide->image"
                                     :help="__('A wide, high-quality photo, at least 1920 px wide. JPG, PNG or WebP, up to 6 MB. Text sits on the left, so keep the main subject to the right.')" />
                <x-admin.checkbox name="is_active" :label="__('Show this slide')" :checked="$slide->is_active" />
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.homepage.index')" :submit="__('Save slide')" />
    </form>
@endsection
