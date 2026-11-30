@extends('layouts.site')

@section('title', __('About Us'))
@section('meta_description', (string) ($introduction?->excerpt ?? $site['description']))

@section('content')
    <x-site.page-header :title="__('About Us')" :intro="$introduction?->excerpt ?? $site['description']" :crumbs="[['label' => __('About Us'), 'url' => route('about')]]" />

    @if ($introduction)
        <section class="py-16 sm:py-20">
            <div class="container-site grid gap-12 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:gap-16">
                <div>
                    <h2 class="text-2xl font-semibold tracking-tight text-brand sm:text-3xl">{{ $introduction->title }}</h2>
                    <x-site.rich-text :html="$introduction->content" class="mt-6" />
                </div>
                @if ($introduction->imageUrl())
                    <x-site.image :src="$introduction->imageUrl()" :alt="$introduction->title" class="aspect-[4/3] w-full rounded-(--radius-card) lg:sticky lg:top-40" data-reveal />
                @endif
            </div>
        </section>
    @endif

    @php $others = $pages->reject(fn ($p) => in_array($p->slug, [\App\Models\Page::INTRODUCTION], true)); @endphp
    @if ($others->isNotEmpty())
        <section class="border-t border-line bg-white py-16 sm:py-20">
            <div class="container-site">
                <x-site.section-heading :title="__('Learn more about the school')" />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                    @foreach ($others as $page)
                        <a href="{{ route('about.show', $page) }}" class="card-lift group flex flex-col rounded-(--radius-card) border border-line bg-surface p-6">
                            <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand transition-colors duration-300 group-hover:bg-brand group-hover:text-white" aria-hidden="true">
                                <x-heroicon-o-book-open class="size-6" />
                            </span>
                            <h3 class="mt-4 text-lg font-semibold text-ink group-hover:text-brand">{{ $page->title }}</h3>
                            @if ($page->excerpt)<p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-muted">{{ $page->excerpt }}</p>@endif
                            <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-link">{{ __('Read more') }}<x-heroicon-m-chevron-right class="size-4 transition-transform duration-300 group-hover:translate-x-0.5" aria-hidden="true" /></span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($leaders->isNotEmpty())
        <section class="py-16 sm:py-20">
            <div class="container-site">
                <x-site.section-heading :title="__('School leadership')" :link="module_enabled('team') ? route('team') : null" :link-label="__('Meet the whole team')" />
                <ul class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                    @foreach ($leaders as $person)
                        @include('site.partials.person', ['person' => $person])
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($policies->isNotEmpty())
        <section class="border-t border-line bg-white py-16 sm:py-20">
            <div class="container-site">
                <x-site.section-heading :title="__('School policies')" :subtitle="__('Guidelines that shape daily life at school.')" />
                <ul class="mt-8 divide-y divide-line rounded-(--radius-card) border border-line">
                    @foreach ($policies as $policy)
                        <li>
                            <a href="{{ route('about.show', $policy) }}" class="group flex items-center justify-between gap-4 px-5 py-4 transition-colors hover:bg-brand-50">
                                <span>
                                    <span class="block font-medium text-ink">{{ $policy->title }}</span>
                                    @if ($policy->excerpt)<span class="mt-0.5 block text-sm text-muted">{{ $policy->excerpt }}</span>@endif
                                </span>
                                <x-heroicon-m-chevron-right class="size-5 shrink-0 text-slate-400 transition duration-300 group-hover:translate-x-0.5 group-hover:text-brand" aria-hidden="true" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
