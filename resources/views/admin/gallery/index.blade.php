@extends('layouts.admin')

@section('title', __('Gallery'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Gallery')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Gallery')" :description="__('Photo and video albums. The order here is the order visitors see.')">
        <a href="{{ route('admin.gallery.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Create an album') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search albums')">
        <label for="filter-category" class="sr-only">{{ __('Category') }}</label>
        <select id="filter-category" name="category" class="form-input w-auto">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('All statuses') }}</option>
            <option value="published" @selected(request('status') === 'published')>{{ __('Published') }}</option>
            <option value="draft" @selected(request('status') === 'draft')>{{ __('Draft') }}</option>
        </select>
    </x-admin.filters>

    @if ($albums->isEmpty())
        <x-admin.empty title="{{ request()->hasAny(['q', 'status', 'category']) ? __('No albums match these filters') : __('No albums yet') }}"
                       :action="route('admin.gallery.create')" :action-label="__('Create an album')" icon="photo" />
    @else
        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($albums as $album)
                <li class="panel flex flex-col overflow-hidden">
                    <a href="{{ route('admin.gallery.edit', $album) }}" class="block aspect-[16/10] bg-surface">
                        @if ($album->coverUrl())
                            <img src="{{ $album->coverUrl() }}" alt="" loading="lazy" class="size-full object-cover">
                        @else
                            <span class="grid size-full place-items-center"><x-heroicon-o-photo class="size-10 text-slate-300" aria-hidden="true" /></span>
                        @endif
                    </a>
                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('admin.gallery.edit', $album) }}" class="font-medium text-ink hover:text-brand">{{ $album->title }}</a>
                            <x-admin.status-badge :model="$album" />
                        </div>
                        <p class="flex flex-wrap gap-x-3 text-xs text-muted">
                            <span>{{ trans_choice(':count item|:count items', $album->items_count) }}</span>
                            @if ($album->category)<span>{{ $album->category->name }}</span>@endif
                            @if ($album->album_date)<span>{{ \App\Support\NepaliDate::format($album->album_date) }}</span>@endif
                        </p>
                        <div class="mt-auto flex items-center justify-between gap-2 pt-2">
                            <x-admin.move-buttons :action="route('admin.gallery.move', $album)" :first="$loop->first && $albums->onFirstPage()" :last="$loop->last && ! $albums->hasMorePages()" :label="__('album')" />
                            <span class="flex items-center gap-3">
                                <a href="{{ route('admin.gallery.edit', $album) }}" class="link-action">{{ __('Manage') }}</a>
                                <x-admin.delete-button :action="route('admin.gallery.destroy', $album)" what="“{{ $album->title }}”" :confirm="__('The album and its photos are removed from the website.')" />
                            </span>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $albums->links() }}</div>
    @endif
@endsection
