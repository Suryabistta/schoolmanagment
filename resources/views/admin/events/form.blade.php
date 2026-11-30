@extends('layouts.admin')

@php $editing = $event->exists; @endphp

@section('title', $editing ? __('Edit event') : __('Add an event'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Events'), 'url' => route('admin.events.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit event') : __('Add an event')">
        @if ($editing)
            <x-admin.status-badge :model="$event" />
            @if ($event->isPublished())<a href="{{ route('events.show', $event) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View on website') }}</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.events.update', $event) : route('admin.events.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" :label="__('Event name')" :value="$event->title" required maxlength="255" />
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-admin.date-field name="starts_at" :label="__('Starts')" :time="true" :value="$event->starts_at" required />
                    <x-admin.date-field name="ends_at" :label="__('Ends')" :time="true" :value="$event->ends_at" :help="__('Optional. For events that run over several days.')" />
                </div>
                <x-admin.field name="location" :label="__('Location')" :value="$event->location" maxlength="255" :placeholder="__('e.g. School ground')" />
                <x-admin.rich-text name="description" :label="__('Description')" :value="$event->description" />
                <x-admin.field name="slug" :label="__('Web address')" :value="$event->slug" :placeholder="__('generated from the name')" :help="__('The end of the link: :url', ['url' => url('/events').'/…'])" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$event->status" />
                    <x-admin.checkbox name="is_cancelled" :label="__('Event cancelled')" :checked="$event->is_cancelled" :help="__('Keeps the event listed with a clear cancelled notice.')" />
                </div>
                @isset($replies)
                    <div class="panel p-5 text-sm">
                        <h2 class="card-title">{{ __('Replies from parents') }}</h2>
                        @unless ($repliesOpen ?? true)
                            <p class="mt-1 text-muted">{{ __('Event replies are switched off in Settings, so parents can no longer reply.') }}</p>
                        @endunless
                        @if ($replies['replies'] === 0)
                            <p class="mt-1 text-muted">{{ __('No replies yet. Parents reply in the app.') }}</p>
                        @else
                            <dl class="mt-3 grid grid-cols-3 gap-3 text-center [&_dt]:text-xs [&_dt]:text-muted [&_dd]:text-lg [&_dd]:font-semibold">
                                <div><dt>{{ __('Going') }}</dt><dd>{{ $replies['going'] }}</dd></div>
                                <div><dt>{{ __('Maybe') }}</dt><dd>{{ $replies['maybe'] }}</dd></div>
                                <div><dt>{{ __('Not going') }}</dt><dd>{{ $replies['not_going'] }}</dd></div>
                            </dl>
                            <p class="mt-3 text-muted">{{ __(':count people coming (families who said Going).', ['count' => $replies['attending']]) }}</p>
                        @endif
                    </div>
                @endisset
                <x-admin.seo-fields :model="$event" :title-fallback="__('the event name')" :description-fallback="__('the start of the description')" />
                <div class="panel p-5">
                    <x-admin.image-field name="image" :label="__('Event photo')" :current="$event->image" :help="__('JPG, PNG or WebP, up to 4 MB.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.events.index')" :submit="__('Save event')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.events.destroy', $event)" :what="__('this event')" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
