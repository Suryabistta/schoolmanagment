@extends('layouts.site')

@section('title', $article->seo_title ?: $article->title)
@section('meta_description', (string) ($article->seo_description ?: $article->excerpt))

@section('og_type', 'article')
@if ($article->imageUrl())
    @section('share_image', $article->imageUrl())
@endif
@push('jsonld')
    <x-site.json-ld :data="\App\Support\StructuredData::article($article, $site)" />
@endpush

@section('content')
    @include('site.partials.preview-banner', ['live' => $article->isPublished()])
    <article>
        <header class="border-b border-line bg-white">
            <div class="container-site max-w-4xl py-10 sm:py-14">
                <nav aria-label="{{ __('Breadcrumb') }}">
                    <ol class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
                        <li><a href="{{ route('home') }}" class="hover:text-brand">{{ __('Home') }}</a></li>
                        <li aria-hidden="true"><x-heroicon-m-chevron-right class="size-4 text-slate-400" /></li>
                        <li><a href="{{ route('news.index') }}" class="hover:text-brand">{{ __('News') }}</a></li>
                        @if ($article->category)
                            <li aria-hidden="true"><x-heroicon-m-chevron-right class="size-4 text-slate-400" /></li>
                            <li><a href="{{ route('news.index', ['category' => $article->category->slug]) }}" class="hover:text-brand">{{ $article->category->name }}</a></li>
                        @endif
                    </ol>
                </nav>
                <h1 class="mt-4 text-3xl font-semibold tracking-tight text-balance text-brand sm:text-4xl lg:text-[2.75rem] lg:leading-[1.15]">{{ $article->title }}</h1>
                @if ($article->excerpt)<p class="mt-4 text-lg leading-relaxed text-muted">{{ $article->excerpt }}</p>@endif
                <p class="mt-6 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                    <x-site.date :date="$article->published_at" />
                    @if ($article->author)<span>By {{ $article->author->name }}</span>@endif
                </p>
            </div>
        </header>

        <div class="container-site max-w-4xl py-12">
            @if ($article->imageUrl())
                <x-site.image :src="$article->imageUrl()" :alt="$article->title" class="mb-10 aspect-[16/9] w-full rounded-(--radius-card)" eager />
            @endif
            <x-site.rich-text :html="$article->content" class="max-w-none" />
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="border-t border-line bg-white py-14">
            <div class="container-site">
                <x-site.section-heading :title="__('Related news')" :link="route('news.index')" :link-label="__('All news')" />
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $item)
                        <x-site.news-card :article="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
