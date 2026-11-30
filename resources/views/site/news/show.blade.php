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
        @php
            $crumbs = [['label' => __('News'), 'url' => route('news.index')]];
            if ($article->category) {
                $crumbs[] = ['label' => $article->category->name, 'url' => route('news.index', ['category' => $article->category->slug])];
            }
            $crumbs[] = ['label' => \Illuminate\Support\Str::limit($article->title, 40), 'url' => url()->current()];
        @endphp
        <x-site.page-header :title="$article->title" :intro="$article->excerpt" :crumbs="$crumbs">
            <p class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-white/80">
                <span class="flex items-center gap-1.5"><x-heroicon-o-calendar-days class="size-4 text-gold-bright" aria-hidden="true" /><x-site.date :date="$article->published_at" /></span>
                @if ($article->author)<span>By {{ $article->author->name }}</span>@endif
            </p>
        </x-site.page-header>

        <div class="container-site py-12 sm:py-14">
            <div class="max-w-4xl">
                @if ($article->imageUrl())
                    <x-site.image :src="$article->imageUrl()" :alt="$article->title" class="mb-10 aspect-[16/9] w-full rounded-(--radius-card)" eager />
                @endif
                <x-site.rich-text :html="$article->content" class="max-w-none" />
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="border-t border-line bg-white py-14">
            <div class="container-site">
                <x-site.section-heading :title="__('Related news')" :link="route('news.index')" :link-label="__('All news')" />
                <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                    @foreach ($related as $item)
                        <x-site.news-card :article="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
