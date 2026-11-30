@extends('layouts.site')

@section('title', $facility->title)
@section('meta_description', (string) ($facility->summary))

@if ($facility->imageUrl())
    @section('share_image', $facility->imageUrl())
@endif

@section('content')
    <x-site.page-header :title="$facility->title" :intro="$facility->summary" :crumbs="[['label' => __('Facilities'), 'url' => route('facilities.index')], ['label' => $facility->title, 'url' => url()->current()]]" />

    <div class="container-site py-14 sm:py-16">
        @if ($facility->imageUrl())
            <x-site.image :src="$facility->imageUrl()" :alt="$facility->title" class="aspect-[21/9] w-full rounded-(--radius-card)" eager />
        @endif
        <x-site.rich-text :html="$facility->description" class="mt-10" />

        @if ($facility->images->isNotEmpty())
            @php $photos = $facility->images->map(fn ($img) => ['src' => $img->url(), 'caption' => $img->caption])->values(); @endphp
            <section class="mt-14" x-data="lightbox(@js($photos))">
                <h2 class="text-xl font-semibold text-brand">{{ __('Photos') }}</h2>
                <ul class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($facility->images as $i => $img)
                        <li>
                            <button type="button" @click="show({{ $i }})" class="block w-full cursor-zoom-in overflow-hidden rounded-(--radius-control)">
                                <img src="{{ $img->url() }}" alt="{{ $img->caption ?: $facility->title }}" loading="lazy" class="aspect-square w-full object-cover transition-transform duration-700 ease-out hover:scale-[1.06]">
                            </button>
                        </li>
                    @endforeach
                </ul>
                @include('site.partials.lightbox')
            </section>
        @endif
    </div>

    @if ($others->isNotEmpty())
        <section class="border-t border-line bg-white py-14">
            <div class="container-site">
                <x-site.section-heading :title="__('Other facilities')" :link="route('facilities.index')" :link-label="__('All facilities')" />
                <div class="mt-8 grid gap-6 sm:grid-cols-3" data-reveal-group>
                    @foreach ($others as $other)
                        <a href="{{ route('facilities.show', $other) }}" class="group block">
                            <div class="card-lift overflow-hidden rounded-(--radius-card)"><x-site.image :src="$other->imageUrl()" icon="building-library" :seed="$other->title" class="aspect-[4/3] w-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" /></div>
                            <span class="mt-3 block font-semibold text-ink group-hover:text-brand">{{ $other->title }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
