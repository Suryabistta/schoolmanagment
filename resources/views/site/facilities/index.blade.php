@extends('layouts.site')

@section('title', __('Facilities'))

@section('content')
    <x-site.page-header :title="__('Facilities')" :intro="__('Spaces and resources that support learning, play and well-being.')" :crumbs="[['label' => __('Facilities'), 'url' => route('facilities.index')]]" />

    <div class="container-site py-14 sm:py-16">
        @if ($facilities->isEmpty())
            <x-site.empty :title="__('Facility information will be published soon')" icon="building-library" />
        @else
            <div class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($facilities as $facility)
                    <article class="group">
                        <a href="{{ route('facilities.show', $facility) }}" class="block overflow-hidden rounded-(--radius-card)" tabindex="-1" aria-hidden="true">
                            <x-site.image :src="$facility->imageUrl()" icon="building-library" class="aspect-[4/3] w-full transition-transform duration-500 group-hover:scale-[1.03]" />
                        </a>
                        <h2 class="mt-4 text-lg font-semibold text-ink"><a href="{{ route('facilities.show', $facility) }}" class="hover:text-brand">{{ $facility->title }}</a></h2>
                        @if ($facility->summary)<p class="mt-1 leading-relaxed text-muted">{{ $facility->summary }}</p>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
