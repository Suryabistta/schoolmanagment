@extends('layouts.admin')

@php $editing = $album->exists; @endphp

@section('title', $editing ? 'Manage album' : 'Create an album')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Gallery', 'url' => route('admin.gallery.index')], ['label' => $editing ? $album->title : 'New album']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? $album->title : 'Create an album'">
        @if ($editing)
            <x-admin.status-badge :model="$album" />
            @if ($album->isPublished())<a href="{{ route('gallery.show', $album) }}" target="_blank" class="btn btn-secondary">View on website</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.gallery.update', $album) : route('admin.gallery.store') }}" x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" label="Album title" :value="$album->title" required maxlength="255" />
                <x-admin.textarea name="description" label="Description" :value="$album->description" rows="3" maxlength="2000" />
                <x-admin.field name="slug" label="Web address" :value="$album->slug" placeholder="generated from the title" :help="'The end of the link: '.url('/gallery').'/…'" />
            </div>
            <div class="panel space-y-5 p-5">
                <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$album->status" />
                <x-admin.select name="category_id" label="Category" :options="$categories" :value="$album->category_id" placeholder="No category" />
                <x-admin.field name="album_date" label="Date" type="date" :value="$album->album_date?->format('Y-m-d')" />
                @if ($events->isNotEmpty())
                    <x-admin.select name="event_id" label="Linked event" :options="$events" :value="$album->event_id" placeholder="None" help="The photos also appear on that event's page." />
                @endif
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.gallery.index')" :submit="$editing ? 'Save album' : 'Create album'">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.gallery.destroy', $album)" what="this album" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>

    @if ($editing)
        @include('admin.gallery.items')
    @endif
@endsection
