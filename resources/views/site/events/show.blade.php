@extends('layouts.site')

@section('title', $event->seo_title ?: $event->title)
@section('meta_description', (string) ($event->seo_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $event->description), 160)))
@if ($event->imageUrl())
    @section('share_image', $event->imageUrl())
@endif
@push('jsonld')
    <x-site.json-ld :data="\App\Support\StructuredData::event($event, $site)" />
@endpush

@section('content')
    <x-site.page-header :title="$event->title" :crumbs="[['label' => __('Events'), 'url' => route('events.index')], ['label' => \Illuminate\Support\Str::limit($event->title, 40), 'url' => url()->current()]]" />

    <div class="container-site grid gap-12 py-12 sm:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-16">
        <div>
            @if ($event->is_cancelled)
                <p class="mb-8 rounded-(--radius-control) border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">{{ __('This event has been cancelled.') }}</p>
            @endif
            @if ($event->imageUrl())
                <x-site.image :src="$event->imageUrl()" :alt="$event->title" class="mb-10 aspect-[16/9] w-full rounded-(--radius-card)" eager />
            @endif
            <x-site.rich-text :html="$event->description" />

            @foreach ($event->albums as $album)
                @php $photos = $album->items->map(fn ($i) => ['src' => $i->url(), 'caption' => $i->caption, 'embed' => $i->embedUrl()])->values(); @endphp
                <section class="mt-14" x-data="lightbox(@js($photos))">
                    <div class="flex items-end justify-between gap-4">
                        <h2 class="text-xl font-semibold text-brand">{{ __('Photos:') }} {{ $album->title }}</h2>
                        @if (module_enabled('gallery'))<a href="{{ route('gallery.show', $album) }}" class="text-sm font-semibold text-link hover:underline">{{ __('Open album') }}</a>@endif
                    </div>
                    <ul class="mt-6 grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($album->items->take(8) as $i => $item)
                            <li><button type="button" @click="show({{ $i }})" class="block w-full overflow-hidden rounded-(--radius-control)">
                                <img src="{{ $item->thumbUrl() }}" alt="{{ $item->caption ?: $album->title }}" loading="lazy" class="aspect-square w-full object-cover">
                            </button></li>
                        @endforeach
                    </ul>
                    @include('site.partials.lightbox')
                </section>
            @endforeach
        </div>

        <aside class="space-y-8">
            <dl class="space-y-4 rounded-(--radius-card) border border-line bg-white p-5 text-sm">
                <div>
                    <dt class="font-semibold text-ink">{{ $event->isMultiDay() ? 'Starts' : 'Date' }}</dt>
                    <dd class="mt-0.5 text-muted"><x-site.date :date="$event->starts_at" time /></dd>
                </div>
                @if ($event->ends_at)
                    <div>
                        <dt class="font-semibold text-ink">{{ __('Ends') }}</dt>
                        <dd class="mt-0.5 text-muted"><x-site.date :date="$event->ends_at" time /></dd>
                    </div>
                @endif
                @if ($event->location)
                    <div>
                        <dt class="font-semibold text-ink">{{ __('Location') }}</dt>
                        <dd class="mt-0.5 text-muted">{{ $event->location }}</dd>
                    </div>
                @endif
            </dl>
            @if ($upcoming->isNotEmpty())
                <div>
                    <p class="text-sm font-semibold text-ink">{{ __('Other upcoming events') }}</p>
                    <ul class="mt-2 divide-y divide-line">
                        @foreach ($upcoming as $item)
                            <li class="py-3">
                                <a href="{{ route('events.show', $item) }}" class="text-sm font-medium text-ink hover:text-brand">{{ $item->title }}</a>
                                <x-site.date :date="$item->starts_at" class="mt-0.5 block text-xs text-muted" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
@endsection
