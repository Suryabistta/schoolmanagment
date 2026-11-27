@extends('layouts.admin')

@section('title', __('News'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('News')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('News')" :description="__('Articles appear on the News page and the homepage.')">
        <a href="{{ route('admin.news-categories.index') }}" class="btn btn-secondary">{{ __('Categories') }}</a>
        <a href="{{ route('admin.news.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Write an article') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search titles')">
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-input w-auto">
            <option value="">{{ __('All statuses') }}</option>
            @foreach (['published' => __('Published'), 'scheduled' => __('Scheduled'), 'draft' => __('Draft')] as $v => $l)
                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        @if ($categories->isNotEmpty())
            <label for="filter-category" class="sr-only">{{ __('Category') }}</label>
            <select id="filter-category" name="category" class="form-input w-auto">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </x-admin.filters>

    @if ($articles->isEmpty())
        <x-admin.empty title="{{ request()->hasAny(['q', 'status', 'category']) ? __('No articles match these filters') : __('No articles yet') }}"
                       :action="route('admin.news.create')" :action-label="__('Write an article')" icon="newspaper" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium"><x-admin.sort-link column="title" :label="__('Title')" /></th>
                    <th class="px-4 py-3 font-medium">{{ __('Category') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium"><x-admin.sort-link column="published_at" :label="__('Publish date')" /></th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($articles as $article)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.news.edit', $article) }}" class="font-medium text-ink hover:text-brand">{{ $article->title }}</a>
                        @if ($article->is_featured)<span class="ml-1 rounded bg-gold-soft px-1.5 py-0.5 text-xs text-brand-900">{{ __('Featured') }}</span>@endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $article->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3"><x-admin.status-badge :model="$article" /></td>
                    <td class="px-4 py-3 whitespace-nowrap text-muted">{{ $article->published_at ? \App\Support\NepaliDate::format($article->published_at) : '—' }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.news.preview', $article) }}" target="_blank" class="link-action">{{ __('Preview') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.news.edit', $article) }}" class="link-action">{{ __('Edit') }}</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <x-admin.delete-button :action="route('admin.news.destroy', $article)" what="“{{ $article->title }}”" />
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $articles->links() }}</div>
    @endif
@endsection
