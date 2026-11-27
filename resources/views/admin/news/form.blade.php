@extends('layouts.admin')

@php $editing = $article->exists; @endphp

@section('title', $editing ? __('Edit article') : __('Write an article'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('News'), 'url' => route('admin.news.index')], ['label' => $editing ? __('Edit') : __('New')]]" />@endsection

@section('content')
    <x-admin.page-header :title="$editing ? __('Edit article') : __('Write an article')">
        @if ($editing)
            <x-admin.status-badge :model="$article" />
            @if ($article->isPublished())
                <a href="{{ route('news.show', $article) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" /> {{ __('View on website') }}</a>
            @else
                <a href="{{ route('admin.news.preview', $article) }}" target="_blank" class="btn btn-secondary"><x-heroicon-o-eye class="size-4" aria-hidden="true" /> {{ __('Preview') }}</a>
            @endif
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.news.update', $article) : route('admin.news.store') }}" enctype="multipart/form-data"
          x-data="{ saving: false, status: @js(old('status', $article->status->value)) }" @submit="saving = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <div class="panel space-y-5 p-5 sm:p-6">
                    <x-admin.field name="title" :label="__('Title')" :value="$article->title" required maxlength="255" />
                    <x-admin.textarea name="excerpt" :label="__('Summary')" :value="$article->excerpt" rows="2" maxlength="500"
                                      :help="__('One or two sentences shown on news cards and under the title.')" />
                    <x-admin.rich-text name="content" :label="__('Article')" :value="$article->content" />
                </div>

                <details class="panel p-5 sm:p-6" @if ($errors->hasAny(['slug', 'seo_title', 'seo_description'])) open @endif>
                    <summary class="form-section-title cursor-pointer">{{ __('Search engines and web address') }}</summary>
                    <div class="mt-5 space-y-5">
                        <x-admin.field name="slug" :label="__('Web address')" :value="$article->slug" :placeholder="__('generated from the title')"
                                       :help="__('The end of the link: :url', ['url' => url('/news').'/'.($article->slug ?: 'your-article-title')])" />
                        <x-admin.field name="seo_title" :label="__('Search title')" :value="$article->seo_title" maxlength="70" :help="__('Optional. Up to 70 characters. Defaults to :fallback.', ['fallback' => __('the article title')])" />
                        <x-admin.textarea name="seo_description" :label="__('Search description')" :value="$article->seo_description" rows="2" maxlength="160" :help="__('Optional. Up to 160 characters. Defaults to :fallback.', ['fallback' => __('the summary')])" />
                    </div>
                </details>
            </div>

            <div class="space-y-5">
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="status" :label="__('Status')" :options="['draft' => __('Draft (not visible)'), 'published' => __('Published')]" :value="$article->status" x-model="status" />
                    <x-admin.date-field name="published_at" :label="__('Publish date')" :time="true" :value="$article->published_at"
                                   :help="__('Leave empty to publish now. A future date schedules the article.')" />
                    <x-admin.checkbox name="is_featured" :label="__('Feature this article')" :checked="$article->is_featured" :help="__('Featured articles are highlighted.')" />
                </div>
                <div class="panel space-y-5 p-5">
                    <x-admin.select name="category_id" :label="__('Category')" :options="$categories" :value="$article->category_id" :placeholder="__('No category')" />
                    <x-admin.image-field name="featured_image" :label="__('Featured image')" :current="$article->featured_image" :help="__('JPG, PNG or WebP, up to 4 MB. Landscape works best.')" />
                </div>
            </div>
        </div>

        <x-admin.form-actions :cancel="route('admin.news.index')" :submit="__('Save article')">
            @if ($editing)
                <x-admin.delete-button :action="route('admin.news.destroy', $article)" :what="__('this article')" />
            @endif
        </x-admin.form-actions>
    </form>
@endsection
