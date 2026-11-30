@extends('layouts.site')

@section('title', $album->title)
@section('meta_description', (string) ($album->description))

@php $items = $album->items->map(fn ($i) => ['src' => $i->url(), 'caption' => $i->caption, 'embed' => $i->embedUrl()])->values(); @endphp

@if ($album->coverUrl())
    @section('share_image', $album->coverUrl())
@endif

@section('content')
    <x-site.page-header :title="$album->title" :intro="$album->description" :crumbs="[['label' => __('Gallery'), 'url' => route('gallery.index')], ['label' => \Illuminate\Support\Str::limit($album->title, 40), 'url' => url()->current()]]">
        <p class="mt-6 flex flex-wrap gap-x-4 gap-y-1 text-sm text-white/80">
            @if ($album->album_date)<x-site.date :date="$album->album_date" />@endif
            @if ($album->category)<a href="{{ route('gallery.index', ['category' => $album->category->slug]) }}" class="hover:text-white hover:underline">{{ $album->category->name }}</a>@endif
            @if ($album->event && module_enabled('events'))<a href="{{ route('events.show', $album->event) }}" class="font-medium text-gold-bright hover:underline">{{ __('About the event') }}</a>@endif
        </p>
    </x-site.page-header>

    <div class="container-site py-12" x-data="lightbox(@js($items))">
        @if ($album->items->isEmpty())
            <x-site.empty :title="__('This album is empty')" icon="photo" />
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" data-reveal-group>
                @foreach ($album->items as $i => $item)
                    <li>
                        <button type="button" @click="show({{ $i }})" class="group relative block w-full cursor-zoom-in overflow-hidden rounded-(--radius-control) bg-brand-50"
                                aria-label="{{ $item->isVideo() ? 'Play video' : 'View photo' }}{{ $item->caption ? ': '.$item->caption : '' }}">
                            @if ($item->thumbUrl())
                                <img src="{{ $item->thumbUrl() }}" alt="" loading="lazy" class="aspect-square w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.06]">
                            @else
                                <x-site.image icon="film" :seed="$i" class="aspect-square w-full" />
                            @endif
                            @unless ($item->isVideo())
                                <span class="absolute inset-0 grid place-items-center bg-brand-900/0 opacity-0 transition duration-300 group-hover:bg-brand-900/35 group-hover:opacity-100 group-focus-visible:bg-brand-900/35 group-focus-visible:opacity-100" aria-hidden="true">
                                    <span class="grid size-12 place-items-center rounded-full bg-white/90 text-brand"><x-heroicon-o-magnifying-glass-plus class="size-6" /></span>
                                </span>
                            @endunless
                            @if ($item->isVideo())
                                <span class="absolute inset-0 grid place-items-center"><span class="grid size-14 place-items-center rounded-full bg-brand-900/70 text-white"><x-heroicon-s-play class="ml-0.5 size-7" /></span></span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
        @include('site.partials.lightbox')
    </div>
@endsection
