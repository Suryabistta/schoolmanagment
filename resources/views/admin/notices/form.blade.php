@extends('layouts.admin')

@php $editing = $notice->exists; @endphp

@section('title', $editing ? 'Edit notice' : 'Post a notice')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Notices', 'url' => route('admin.notices.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit notice' : 'Post a notice'">
        @if ($editing)
            <x-admin.status-badge :model="$notice" />
            @if ($notice->isPublished())<a href="{{ route('notices.show', $notice) }}" target="_blank" class="btn btn-secondary">View on website</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.notices.update', $notice) : route('admin.notices.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" label="Title" :value="$notice->title" required maxlength="255" />
                <x-admin.rich-text name="description" label="Notice text" :value="$notice->description"
                                   help="You can write the notice here, attach a PDF, or both." />
                <x-admin.file-field name="attachment" label="PDF attachment" :current="$notice->attachment" :current-url="$notice->attachmentUrl()"
                                    help="PDF only, up to 10 MB. Visitors can download it from the notice." />
                <x-admin.field name="slug" label="Web address" :value="$notice->slug" placeholder="generated from the title" :help="'The end of the link: '.url('/notices').'/…'" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$notice->status" />
                    <x-admin.field name="published_at" label="Publish date" type="datetime-local" :value="$notice->published_at?->format('Y-m-d\TH:i')" help="Leave empty to publish now." />
                    <x-admin.field name="expires_at" label="Expiry date" type="date" :value="$notice->expires_at?->format('Y-m-d')" help="Optional. After this date the notice moves to the archive." />
                    <x-admin.checkbox name="is_pinned" label="Pin as important" :checked="$notice->is_pinned" help="Pinned notices stay at the top of the list." />
                </div>
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="category_id" label="Category" :options="$categories" :value="$notice->category_id" placeholder="No category" />
                    @if ($audiences)
                        <x-admin.select name="audience" label="Who can see this" :options="$audiences" :value="$audience" placeholder="Everyone (website and app)"
                                        help="A class or section notice is not shown on the public website; parents of that class see it in the app." />
                    @endif
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.notices.index')" submit="Save notice">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.notices.destroy', $notice)" what="this notice" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
