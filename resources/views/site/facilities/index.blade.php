@extends('layouts.site')

@section('title', __('Facilities'))

@section('content')
    <x-site.page-header :title="__('Facilities')" :intro="__('Spaces and resources that support learning, play and well-being.')" :crumbs="[['label' => __('Facilities'), 'url' => route('facilities.index')]]" />

    <div class="container-site py-14 sm:py-16">
        @if ($facilities->isEmpty())
            <x-site.empty :title="__('Facility information will be published soon')" icon="building-library" />
        @else
            <div class="grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($facilities as $facility)
                    <article class="group relative">
                        <div class="card-lift overflow-hidden rounded-(--radius-card)">
                            <x-site.image :src="$facility->imageUrl()" icon="building-library" :seed="$facility->title" class="aspect-[4/3] w-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                        </div>
                        <h2 class="mt-4 text-lg font-semibold text-ink"><a href="{{ route('facilities.show', $facility) }}" class="after:absolute after:inset-0 group-hover:text-brand">{{ $facility->title }}</a></h2>
                        @if ($facility->summary)<p class="mt-1 leading-relaxed text-muted">{{ $facility->summary }}</p>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
