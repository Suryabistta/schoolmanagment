@extends('layouts.admin')

@php $editing = $article->exists; @endphp

@section('title', $editing ? 'Edit article' : 'Write an article')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'News', 'url' => route('admin.news.index')], ['label' => $editing ? 'Edit' : 'New']]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? 'Edit article' : 'Write an article'">
        @if ($editing)
            <x-admin.status-badge :model="$article" />
            <a href="{{ route('admin.news.preview', $article) }}" target="_blank" class="btn btn-secondary">Preview</a>
            @if ($article->isPublished())
                <a href="{{ route('news.show', $article) }}" target="_blank" class="btn btn-secondary">View on website</a>
            @endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.news.update', $article) : route('admin.news.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false, status: @js(old('status', $article->status->value)) }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <div class="panel space-y-5 p-5 sm:p-6">
                    <x-admin.field name="title" label="Title" :value="$article->title" required maxlength="255" />
                    <x-admin.textarea name="excerpt" label="Summary" :value="$article->excerpt" rows="2" maxlength="500"
                                      help="One or two sentences shown on news cards and under the title." />
                    <x-admin.rich-text name="content" label="Article" :value="$article->content" />
                </div>

                <details class="panel p-5 sm:p-6" @if ($errors->hasAny(['slug', 'seo_title', 'seo_description'])) open @endif>
                    <summary class="cursor-pointer font-medium text-ink">Search engines and web address</summary>
                    <div class="mt-5 space-y-5">
                        <x-admin.field name="slug" label="Web address" :value="$article->slug" placeholder="generated from the title"
                                       :help="'The end of the link: '.url('/news').'/'.($article->slug ?: 'your-article-title')" />
                        <x-admin.field name="seo_title" label="Search title" :value="$article->seo_title" maxlength="70" help="Optional. Up to 70 characters. Defaults to the article title." />
                        <x-admin.textarea name="seo_description" label="Search description" :value="$article->seo_description" rows="2" maxlength="160" help="Optional. Up to 160 characters. Defaults to the summary." />
                    </div>
                </details>
            </div>

            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" label="Status" :options="['draft' => 'Draft (not visible)', 'published' => 'Published']" :value="$article->status" x-model="status" />
                    <x-admin.field name="published_at" label="Publish date" type="datetime-local" :value="$article->published_at?->format('Y-m-d\TH:i')"
                                   help="Leave empty to publish now. A future date schedules the article." />
                    <x-admin.checkbox name="is_featured" label="Feature this article" :checked="$article->is_featured" help="Featured articles are highlighted." />
                </div>
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="category_id" label="Category" :options="$categories" :value="$article->category_id" placeholder="No category" />
                    <x-admin.image-field name="featured_image" label="Featured image" :current="$article->featured_image" help="JPG, PNG or WebP, up to 4 MB. Landscape works best." />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.news.index')" submit="Save article">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.news.destroy', $article)" what="this article" class="mr-auto self-center" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
