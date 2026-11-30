@extends('layouts.admin')

@php $editing = $facility->exists; @endphp

@section('title', $editing ? __('Edit facility') : __('Add a facility'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Facilities'), 'url' => route('admin.facilities.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit facility') : __('Add a facility')">
        @if ($editing)
            <x-admin.status-badge :model="$facility" />
            @if ($facility->isPublished())<a href="{{ route('facilities.show', $facility) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View on website') }}</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.facilities.update', $facility) : route('admin.facilities.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" :label="__('Facility name')" :value="$facility->title" required maxlength="255" :placeholder="__('e.g. Science laboratory')" />
                <x-admin.textarea name="summary" :label="__('Summary')" :value="$facility->summary" rows="2" maxlength="500" :help="__('Shown on facility cards.')" />
                <x-admin.rich-text name="description" :label="__('Description')" :value="$facility->description" />
                <x-admin.field name="slug" :label="__('Web address')" :value="$facility->slug" :placeholder="__('generated from the name')" :help="__('The end of the link: :url', ['url' => url('/facilities').'/…'])" />
            </div>
            <div class="space-y-5">
                <div class="panel p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$facility->status" />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="image" :label="__('Main image')" :current="$facility->image" :help="__('JPG, PNG or WebP, up to 4 MB.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.facilities.index')" :submit="__('Save facility')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.facilities.destroy', $facility)" :what="__('this facility')" />
            @endif
        </x-admin.form-actions>
    </form>

    {{-- Additional photos: separate forms so uploads don't resubmit the main form. --}}
    @if ($editing)
        <section class="mt-8 max-w-6xl" aria-labelledby="photos-heading">
            <div class="mb-3">
                <h2 id="photos-heading" class="card-title">{{ __('More photos') }}</h2>
                <p class="card-subtitle">{{ __('Shown in a photo grid on the facility page. Up to 20 photos at a time, 4 MB each.') }}</p>
            </div>

            <form method="POST" action="{{ route('admin.facilities.images.store', $facility) }}" enctype="multipart/form-data" class="card mb-6 flex flex-wrap items-end gap-3 p-5"
                  x-data="{ uploading: false, count: 0 }" @submit="uploading = true">
                @csrf
                <div class="min-w-64 flex-1">
                    <label for="facility-images" class="form-label">{{ __('Add photos') }}</label>
                    <input id="facility-images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" @change="count = $event.target.files.length"
                           class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                    @if ($errors->has('images') || $errors->has('images.*'))
                        <p class="form-error">{{ $errors->first('images') ?: collect($errors->get('images.*'))->flatten()->first() }}</p>
                    @endif
                </div>
                <button type="submit" class="btn btn-primary" :disabled="uploading || count === 0">
                    <span x-text="uploading ? @js(__('Uploading…')) : (count > 1 ? @js(__('Upload :count photos')).replace(':count', count) : @js(__('Upload photo')))">{{ __('Upload photos') }}</span>
                </button>
            </form>

            @if ($facility->images->isEmpty())
                <x-admin.empty :title="__('No extra photos yet')" icon="photo" />
            @else
                <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($facility->images as $image)
                        <li class="card flex flex-col overflow-hidden">
                            <img src="{{ $image->url() }}" alt="{{ $image->caption }}" loading="lazy" class="aspect-[4/3] w-full bg-surface object-cover">
                            <div class="flex flex-1 flex-col gap-3 p-4">
                                <form method="POST" action="{{ route('admin.facilities.images.update', [$facility, $image]) }}" class="flex gap-2">
                                    @csrf @method('PUT')
                                    <label for="caption-{{ $image->id }}" class="sr-only">{{ __('Caption') }}</label>
                                    <input id="caption-{{ $image->id }}" name="caption" value="{{ $image->caption }}" maxlength="255" placeholder="{{ __('Add a caption') }}" class="form-input">
                                    <button class="btn btn-secondary">{{ __('Save') }}</button>
                                </form>
                                <div class="mt-auto flex items-center justify-between">
                                    <x-admin.move-buttons :action="route('admin.facilities.images.move', [$facility, $image])" :first="$loop->first" :last="$loop->last" :label="__('photo')" />
                                    <x-admin.delete-button :action="route('admin.facilities.images.destroy', [$facility, $image])" :what="__('this photo')" :confirm="__('The photo file is deleted permanently.')" />
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection
