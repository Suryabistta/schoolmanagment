@extends('layouts.site')

@section('title', __('Achievements'))

@section('content')
    <x-site.page-header :title="__('Achievements')" :intro="__('Results, awards and recognition earned by our students and school.')" :crumbs="[['label' => __('Achievements'), 'url' => route('achievements')]]" />

    <div class="container-site py-12 sm:py-14">
        @if ($categories->count() > 1)
            <x-site.filter-pills :label="__('Achievement categories')" :options="collect([['label' => __('All'), 'url' => route('achievements'), 'active' => ! $activeCategory]])
                ->concat($categories->map(fn ($c) => ['label' => __($c->label()), 'url' => route('achievements', ['category' => $c->value]), 'active' => $activeCategory === $c]))" />
        @endif

        @if ($achievements->isEmpty())
            <x-site.empty :title="__('Achievements will be published soon')" icon="trophy" class="mt-8" />
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($achievements as $item)
                    <article class="card-lift group flex flex-col overflow-hidden rounded-(--radius-card) border border-line bg-white">
                        <div class="aspect-[16/10] overflow-hidden">
                            <x-site.image :src="$item->imageUrl()" :alt="$item->title" icon="trophy" class="size-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                        </div>
                        <div class="p-5">
                            <p class="text-sm font-medium text-gold-ink">{{ __($item->category->label()) }}</p>
                            <h2 class="mt-1 text-lg leading-snug font-semibold text-ink">{{ $item->title }}</h2>
                            @if ($item->achieved_on)<x-site.date :date="$item->achieved_on" class="mt-1 block text-sm text-muted" />@endif
                            @if ($item->description)<p class="mt-3 text-sm leading-relaxed text-muted">{{ $item->description }}</p>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-12">{{ $achievements->links() }}</div>
        @endif
    </div>
@endsection
