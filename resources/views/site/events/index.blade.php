@extends('layouts.site')

@section('title', $past ? 'Past events' : 'Upcoming events')

@section('content')
    <x-site.page-header :title="__('Events')" :intro="__('What\'s coming up at school, and a record of what we\'ve celebrated.')" :crumbs="[['label' => __('Events'), 'url' => route('events.index')]]">
        @include('site.partials.publishing-tabs', ['current' => 'events'])
    </x-site.page-header>

    <div class="container-site py-12 sm:py-14">
        <x-site.filter-pills :label="__('Event timing')" :options="[
            ['label' => __('Upcoming'), 'url' => route('events.index'), 'active' => ! $past],
            ['label' => __('Past events'), 'url' => route('events.index', ['show' => 'past']), 'active' => $past],
        ]" />

        @if ($events->isEmpty())
            <x-site.empty :title="$past ? __('No past events yet') : __('No upcoming events are scheduled')" icon="calendar-days" class="mt-8">
                @unless ($past)<a href="{{ route('events.index', ['show' => 'past']) }}" class="text-link hover:underline">{{ __('See past events') }}</a>@endunless
            </x-site.empty>
        @else
            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($events as $event)
                    <article class="card-lift group relative flex flex-col overflow-hidden rounded-(--radius-card) border border-line bg-white">
                        <div class="aspect-[16/9] overflow-hidden">
                            <x-site.image :src="$event->imageUrl()" icon="calendar-days" :seed="$event->title" class="size-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                        </div>
                        <div class="flex flex-1 gap-4 p-5">
                            <x-site.date-badge :date="$event->starts_at" />
                            <div class="min-w-0">
                                <h2 class="text-lg leading-snug font-semibold text-ink"><a href="{{ route('events.show', $event) }}" class="after:absolute after:inset-0 group-hover:text-brand">{{ $event->title }}</a></h2>
                                @if ($event->location)<p class="mt-1 flex items-center gap-1.5 text-sm text-muted"><x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />{{ $event->location }}</p>@endif
                                @if ($event->is_cancelled)<p class="mt-1 text-sm font-medium text-red-700">{{ __('Cancelled') }}</p>@endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-12">{{ $events->links() }}</div>
        @endif
    </div>
@endsection
