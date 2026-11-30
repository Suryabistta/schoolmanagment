@extends('layouts.site')

@section('title', $activeCategory ? $activeCategory->name.' photos' : 'Gallery')

@section('content')
    <x-site.page-header :title="__('Gallery')" :intro="__('Moments from classrooms, celebrations, sports and trips.')" :crumbs="[['label' => __('Gallery'), 'url' => route('gallery.index')]]" />

    <div class="container-site py-12 sm:py-14">
        @if ($categories->count() > 1)
            <x-site.filter-pills :label="__('Album categories')" :options="collect([['label' => __('All albums'), 'url' => route('gallery.index'), 'active' => ! $activeCategory]])
                ->concat($categories->map(fn ($c) => ['label' => $c->name, 'url' => route('gallery.index', ['category' => $c->slug]), 'active' => $activeCategory?->is($c)]))" />
        @endif

        @if ($albums->isEmpty())
            <x-site.empty :title="__('No photo albums have been published yet')" icon="photo" class="mt-8" />
        @else
            <div class="mt-8 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($albums as $album)
                    <a href="{{ route('gallery.show', $album) }}" class="group block">
                        <div class="card-lift relative overflow-hidden rounded-(--radius-card)">
                            <x-site.image :src="$album->coverUrl()" :alt="$album->title" icon="photo" class="aspect-[4/3] w-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                            <span class="absolute top-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-brand-900/75 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm" aria-hidden="true">
                                <x-heroicon-o-photo class="size-4" aria-hidden="true" />{{ $album->items_count }}
                            </span>
                        </div>
                        <h2 class="mt-4 text-lg font-semibold text-ink group-hover:text-brand">{{ $album->title }}</h2>
                        <p class="mt-1 flex flex-wrap gap-x-3 text-sm text-muted">
                            <span>{{ $album->items_count }} {{ \Illuminate\Support\Str::plural('item', $album->items_count) }}</span>
                            @if ($album->category)<span>{{ $album->category->name }}</span>@endif
                            @if ($album->album_date)<span>{{ $album->album_date->format('M Y') }}</span>@endif
                        </p>
                    </a>
                @endforeach
            </div>
            <div class="mt-12">{{ $albums->links() }}</div>
        @endif
    </div>
@endsection
