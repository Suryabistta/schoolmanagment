@extends('layouts.site')

@section('title', $activeCategory ? $activeCategory->name.' news' : 'News')

@section('content')
    <x-site.page-header :title="__('News')" :intro="__('Stories and updates from around the school.')" :crumbs="[['label' => __('News'), 'url' => route('news.index')]]">
        @include('site.partials.publishing-tabs', ['current' => 'news'])
    </x-site.page-header>

    <div class="container-site py-12 sm:py-14">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            @if ($categories->isNotEmpty())
                <x-site.filter-pills :label="__('News categories')" :options="collect([['label' => __('All'), 'url' => route('news.index', array_filter(['q' => $search])), 'active' => ! $activeCategory]])
                    ->concat($categories->map(fn ($c) => ['label' => $c->name, 'url' => route('news.index', array_filter(['category' => $c->slug, 'q' => $search])), 'active' => $activeCategory?->is($c)]))" />
            @endif
            <x-site.search-form :action="route('news.index')" :value="$search" :placeholder="__('Search news')" :keep="['category' => $activeCategory?->slug]" />
        </div>

        @if ($articles->isEmpty())
            <x-site.empty :title="$search ? __('No news matches “:search”', ['search' => $search]) : __('No news has been published yet')" icon="newspaper" class="mt-10">
                @if ($search || $activeCategory)<a href="{{ route('news.index') }}" class="text-link hover:underline">{{ __('Show all news') }}</a>@endif
            </x-site.empty>
        @else
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($articles as $article)
                    <x-site.news-card :article="$article" />
                @endforeach
            </div>
            <div class="mt-12">{{ $articles->links() }}</div>
        @endif
    </div>
@endsection
