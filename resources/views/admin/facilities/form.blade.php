@extends('layouts.admin')

@php $editing = $facility->exists; @endphp

@section('title', $editing ? 'Edit facility' : 'Add a facility')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Facilities', 'url' => route('admin.facilities.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit facility' : 'Add a facility'">
        @if ($editing)
            <x-admin.status-badge :model="$facility" />
            @if ($facility->isPublished())<a href="{{ route('facilities.show', $facility) }}" target="_blank" class="btn btn-secondary">View on website</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.facilities.update', $facility) : route('admin.facilities.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" label="Facility name" :value="$facility->title" required maxlength="255" placeholder="e.g. Science laboratory" />
                <x-admin.textarea name="summary" label="Summary" :value="$facility->summary" rows="2" maxlength="500" help="Shown on facility cards." />
                <x-admin.rich-text name="description" label="Description" :value="$facility->description" />
                <x-admin.field name="slug" label="Web address" :value="$facility->slug" placeholder="generated from the name" :help="'The end of the link: '.url('/facilities').'/…'" />
            </div>
            <div class="space-y-5">
                <div class="panel p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$facility->status" />
                </div>
                <div class="panel p-5">
                    <x-admin.image-field name="image" label="Main image" :current="$facility->image" help="JPG, PNG or WebP, up to 4 MB." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.facilities.index')" submit="Save facility">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.facilities.destroy', $facility)" what="this facility" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>

    {{-- Additional photos: separate forms so uploads don't resubmit the main form. --}}
    @if ($editing)
        <section class="panel mt-8 p-5 sm:p-6" aria-labelledby="photos-heading">
            <h2 id="photos-heading" class="font-semibold text-ink">More photos</h2>
            <p class="mt-1 text-sm text-muted">Shown in a photo grid on the facility page. Up to 20 photos at a time, 4 MB each.</p>

            <form method="POST" action="{{ route('admin.facilities.images.store', $facility) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3"
                  x-data="{ uploading: false, count: 0 }" @submit="uploading = true">
                @csrf
                <div class="min-w-64 flex-1">
                    <label for="facility-images" class="form-label">Add photos</label>
                    <input id="facility-images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" @change="count = $event.target.files.length"
                           class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
                    @if ($errors->has('images') || $errors->has('images.*'))
                        <p class="form-error">{{ $errors->first('images') ?: collect($errors->get('images.*'))->flatten()->first() }}</p>
                    @endif
                </div>
                <button type="submit" class="btn btn-primary" :disabled="uploading || count === 0">
                    <span x-text="uploading ? 'Uploading…' : (count > 1 ? 'Upload ' + count + ' photos' : 'Upload photo')">Upload photos</span>
                </button>
            </form>

            @if ($facility->images->isEmpty())
                <p class="mt-6 text-sm text-muted">No extra photos yet.</p>
            @else
                <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($facility->images as $image)
                        <li class="overflow-hidden rounded-(--radius-control) border border-line">
                            <img src="{{ $image->url() }}" alt="{{ $image->caption }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            <div class="space-y-3 p-3">
                                <form method="POST" action="{{ route('admin.facilities.images.update', [$facility, $image]) }}" class="flex gap-2">
                                    @csrf @method('PUT')
                                    <label for="caption-{{ $image->id }}" class="sr-only">Caption</label>
                                    <input id="caption-{{ $image->id }}" name="caption" value="{{ $image->caption }}" maxlength="255" placeholder="Add a caption" class="form-input">
                                    <button class="btn btn-secondary">Save</button>
                                </form>
                                <div class="flex items-center justify-between">
                                    <x-admin.move-buttons :action="route('admin.facilities.images.move', [$facility, $image])" :first="$loop->first" :last="$loop->last" label="photo" />
                                    <x-admin.delete-button :action="route('admin.facilities.images.destroy', [$facility, $image])" what="this photo" confirm="The photo file is deleted permanently." />
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection
