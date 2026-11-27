@extends('layouts.admin')

@php $editing = $notice->exists; @endphp

@section('title', $editing ? __('Edit notice') : __('Post a notice'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Notices'), 'url' => route('admin.notices.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit notice') : __('Post a notice')">
        @if ($editing)
            <x-admin.status-badge :model="$notice" />
            @if ($notice->isPublished())<a href="{{ route('notices.show', $notice) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View on website') }}</a>@endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.notices.update', $notice) : route('admin.notices.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="panel space-y-5 p-5 sm:p-6">
                <x-admin.field name="title" :label="__('Title')" :value="$notice->title" required maxlength="255" />
                <x-admin.rich-text name="description" :label="__('Notice text')" :value="$notice->description"
                                   :help="__('You can write the notice here, attach a PDF, or both.')" />
                <x-admin.file-field name="attachment" :label="__('PDF attachment')" :current="$notice->attachment" :current-url="$notice->attachmentUrl()"
                                    :help="__('PDF only, up to 10 MB. Visitors can download it from the notice.')" />
                <x-admin.field name="slug" :label="__('Web address')" :value="$notice->slug" :placeholder="__('generated from the title')" :help="__('The end of the link: :url', ['url' => url('/notices').'/…'])" />
            </div>
            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$notice->status" />
                    <x-admin.date-field name="published_at" :label="__('Publish date')" :time="true" :value="$notice->published_at" :help="__('Leave empty to publish now.')" />
                    <x-admin.date-field name="expires_at" :label="__('Expiry date')" :value="$notice->expires_at" :help="__('Optional. After this date the notice moves to the archive.')" />
                    <x-admin.checkbox name="is_pinned" :label="__('Pin as important')" :checked="$notice->is_pinned" :help="__('Pinned notices stay at the top of the list.')" />
                </div>
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="category_id" :label="__('Category')" :options="$categories" :value="$notice->category_id" :placeholder="__('No category')" />
                    @if ($audiences)
                        <x-admin.select name="audience" :label="__('Who can see this')" :options="$audiences" :value="$audience" :placeholder="__('Everyone (website and app)')"
                                        :help="__('A class or section notice is not shown on the public website; parents of that class see it in the app.')" />
                    @endif
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.notices.index')" :submit="__('Save notice')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.notices.destroy', $notice)" :what="__('this notice')" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
