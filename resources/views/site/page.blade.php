{{-- Generic CMS page (About subpages, policies, academic pages, privacy policy). --}}
@extends('layouts.site')

@section('title', $page->seo_title ?: $page->title)
@section('meta_description', (string) ($page->seo_description ?: $page->excerpt))
@if ($page->imageUrl())
    @section('share_image', $page->imageUrl())
@endif

@php
    $crumbs = $section ? [['label' => $section['label'], 'url' => route($section['route'])]] : [];
    $crumbs[] = ['label' => $page->title, 'url' => url()->current()];
    $routeFor = fn ($p) => match ($p->type) {
        \App\Enums\PageType::Academic => route('academics.page', $p),
        \App\Enums\PageType::General => route('page.show', $p),
        default => route('about.show', $p),
    };
    $isPrincipal = $page->slug === \App\Models\Page::PRINCIPAL_MESSAGE;
@endphp

@section('content')
    <x-site.page-header :title="$page->title" :intro="$isPrincipal ? null : $page->excerpt" :crumbs="$crumbs" />

    <div class="container-site grid gap-12 py-14 sm:py-16 lg:grid-cols-[minmax(0,1fr)_17rem] lg:gap-16">
        <article>
            @if ($isPrincipal)
                <div class="mb-10 flex flex-col gap-6 sm:flex-row sm:items-end">
                    <x-site.image :src="$page->imageUrl()" :alt="$page->datum('name', __('Principal'))" icon="user" :initials="$page->datum('name')" class="aspect-[4/5] w-48 shrink-0 rounded-(--radius-card)" eager />
                    <div>
                        @if ($page->datum('name'))<p class="text-xl font-semibold text-ink">{{ $page->datum('name') }}</p>@endif
                        <p class="font-medium text-gold-ink">{{ $page->datum('designation', __('Principal')) }}</p>
                        @if ($page->datum('qualification'))<p class="mt-1 text-sm text-muted">{{ $page->datum('qualification') }}</p>@endif
                    </div>
                </div>
            @elseif ($page->imageUrl())
                <x-site.image :src="$page->imageUrl()" :alt="$page->title" class="mb-10 aspect-[16/9] w-full rounded-(--radius-card)" eager />
            @endif
            <x-site.rich-text :html="$page->content" />
        </article>

        @if ($siblings->count() > 1)
            <aside aria-label="{{ __('In this section') }}">
                <nav class="lg:sticky lg:top-40">
                    <p class="text-sm font-semibold text-ink">{{ $section['label'] ?? 'Pages' }}</p>
                    <ul class="mt-3 space-y-1 border-l border-line">
                        @foreach ($siblings as $sibling)
                            <li>
                                <a href="{{ $routeFor($sibling) }}" @if ($sibling->is($page)) aria-current="page" @endif
                                   @class([
                                       '-ml-px block border-l-2 py-1.5 pl-4 text-sm',
                                       'border-gold font-medium text-brand' => $sibling->is($page),
                                       'border-transparent text-muted hover:text-ink' => ! $sibling->is($page),
                                   ])>{{ $sibling->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </aside>
        @endif
    </div>
@endsection
