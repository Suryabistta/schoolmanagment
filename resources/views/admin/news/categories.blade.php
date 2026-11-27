@extends('layouts.admin')

@section('title', __('News categories'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('News'), 'url' => route('admin.news.index')], ['label' => __('Categories')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('News categories')" :description="__('Group articles so visitors can filter them on the News page.')" />

    <form method="POST" action="{{ route('admin.news-categories.store') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-5">
        @csrf
        <div class="min-w-60 flex-1"><x-admin.field name="name" :label="__('New category')" maxlength="100" required :placeholder="__('e.g. Sports')" /></div>
        <button type="submit" class="btn btn-primary">{{ __('Add category') }}</button>
    </form>

    @if ($categories->isEmpty())
        <x-admin.empty :title="__('No categories yet')" icon="tag">{{ __('Add one above. Categories are optional.') }}</x-admin.empty>
    @else
        <ul class="card divide-y divide-line-soft">
            @foreach ($categories as $category)
                <li x-data="{ editing: false }" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <div x-show="!editing" x-transition:enter.opacity.duration.150ms class="min-w-0">
                        <p class="text-sm font-medium text-ink">{{ $category->name }}</p>
                        <p class="text-xs text-muted">{{ trans_choice(':count article|:count articles', $category->articles_count) }}</p>
                    </div>
                    <form x-show="editing" x-transition:enter.opacity.duration.150ms x-cloak method="POST" action="{{ route('admin.news-categories.update', $category) }}" class="flex flex-1 gap-2">
                        @csrf @method('PUT')
                        <label class="sr-only" for="rename-{{ $category->id }}">{{ __('Category name') }}</label>
                        <input id="rename-{{ $category->id }}" name="name" value="{{ $category->name }}" maxlength="100" required class="form-input">
                        <button class="btn btn-primary">{{ __('Save') }}</button>
                        <button type="button" class="btn btn-secondary" @click="editing = false">{{ __('Cancel') }}</button>
                    </form>
                    <div x-show="!editing" x-transition:enter.opacity.duration.150ms class="flex items-center gap-3">
                        <button type="button" @click="editing = true" class="link-action">{{ __('Rename') }}</button>
                        <x-admin.delete-button :action="route('admin.news-categories.destroy', $category)" what="“{{ $category->name }}”"
                                               :confirm="__('Articles in this category are kept and become uncategorised.')" />
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
