@extends('layouts.admin')

@php $editing = $event->exists; @endphp

@section('title', $editing ? 'Edit event' : 'Add an event')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Events', 'url' => route('admin.events.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit event' : 'Add an event'">
        @if ($editing)
            <x-admin.status-badge :model="$event" />
            @if ($event->isPublished())<a href="{{ route('events.show', $event) }}" target="_blank" class="btn btn-secondary">View on website</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.events.update', $event) : route('admin.events.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" label="Event name" :value="$event->title" required maxlength="255" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.field name="starts_at" label="Starts" type="datetime-local" :value="$event->starts_at?->format('Y-m-d\TH:i')" required />
                    <x-admin.field name="ends_at" label="Ends" type="datetime-local" :value="$event->ends_at?->format('Y-m-d\TH:i')" help="Optional. For events that run over several days." />
                </div>
                <x-admin.field name="location" label="Location" :value="$event->location" maxlength="255" placeholder="e.g. School ground" />
                <x-admin.rich-text name="description" label="Description" :value="$event->description" />
                <x-admin.field name="slug" label="Web address" :value="$event->slug" placeholder="generated from the name" :help="'The end of the link: '.url('/events').'/…'" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$event->status" />
                    <x-admin.checkbox name="is_cancelled" label="Event cancelled" :checked="$event->is_cancelled" help="Keeps the event listed with a clear cancelled notice." />
                </div>
                <x-admin.seo-fields :model="$event" title-fallback="the event name" description-fallback="the start of the description" />
                <div class="panel p-5">
                    <x-admin.image-field name="image" label="Event photo" :current="$event->image" help="JPG, PNG or WebP, up to 4 MB." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.events.index')" submit="Save event">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.events.destroy', $event)" what="this event" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
