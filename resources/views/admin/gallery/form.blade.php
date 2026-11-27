@extends('layouts.admin')

@php $editing = $album->exists; @endphp

@section('title', $editing ? __('Manage album') : __('Create an album'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Gallery'), 'url' => route('admin.gallery.index')], ['label' => $editing ? $album->title : __('New album')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? $album->title : __('Create an album')">
        @if ($editing)
            <x-admin.status-badge :model="$album" />
            @if ($album->isPublished())<a href="{{ route('gallery.show', $album) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View on website') }}</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.gallery.update', $album) : route('admin.gallery.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" :label="__('Album title')" :value="$album->title" required maxlength="255" />
                <x-admin.textarea name="description" :label="__('Description')" :value="$album->description" rows="3" maxlength="2000" />
                <x-admin.field name="slug" :label="__('Web address')" :value="$album->slug" :placeholder="__('generated from the title')" :help="__('The end of the link: :url', ['url' => url('/gallery').'/…'])" />
            </div>
            <div class="panel space-y-5 p-5">
                <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$album->status" />
                <x-admin.select name="category_id" :label="__('Category')" :options="$categories" :value="$album->category_id" :placeholder="__('No category')" />
                <x-admin.date-field name="album_date" :label="__('Date')" :value="$album->album_date" />
                @if ($events->isNotEmpty())
                    <x-admin.select name="event_id" :label="__('Linked event')" :options="$events" :value="$album->event_id" :placeholder="__('None')" :help="__('The photos also appear on that event\'s page.')" />
                @endif
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.gallery.index')" :submit="$editing ? __('Save album') : __('Create album')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.gallery.destroy', $album)" :what="__('this album')" />
            @endif
        </x-admin.form-actions>
    </form>

    @if ($editing)
        @include('admin.gallery.items')
    @endif
@endsection
