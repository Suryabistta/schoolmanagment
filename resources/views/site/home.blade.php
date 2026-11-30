@extends('layouts.site')

@php
    $sec = fn (string $key, string $field, $default = null) => $sections->get($key)?->tr($field) ?: $default;
    $multiSlide = $slides->count() > 1;
    $applyUrl = module_enabled('admissions') ? route('admissions') : route('contact');
    $applyLabel = module_enabled('admissions') ? __('Apply now') : __('Contact us');
    // Full class names so Tailwind can detect them.
    $mdCols = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4'];
    $lgCols = [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4'];
    // Ken Burns zoom origins, cycled per slide so consecutive photos drift differently.
    $zoomOrigins = ['30% 40%', '70% 35%', '50% 70%', '20% 60%'];

    // Shortcuts under the hero: the first four whose module is on and route exists (contact always is).
    $quickLinks = collect([
        ['module' => 'admissions', 'route' => 'admissions', 'icon' => 'academic-cap', 'label' => __('Admissions'), 'text' => __('How to apply and ask about seats')],
        ['module' => 'fees', 'route' => 'fees.pay.show', 'icon' => 'credit-card', 'label' => __('Pay fees'), 'text' => __('Check dues and pay online')],
        ['module' => 'notices', 'route' => 'notices.index', 'icon' => 'megaphone', 'label' => __('Notices'), 'text' => __('Official announcements')],
        ['module' => 'events', 'route' => 'events.index', 'icon' => 'calendar-days', 'label' => __('Events'), 'text' => __("What's coming up at school")],
        ['module' => 'news', 'route' => 'news.index', 'icon' => 'newspaper', 'label' => __('News'), 'text' => __('Stories from around the school')],
        ['module' => 'gallery', 'route' => 'gallery.index', 'icon' => 'photo', 'label' => __('Gallery'), 'text' => __('Photos from school life')],
        ['module' => null, 'route' => 'contact', 'icon' => 'phone', 'label' => __('Contact us'), 'text' => __('Call, email or visit')],
    ])->filter(fn (array $link) => ($link['module'] === null || module_enabled($link['module'])) && \Illuminate\Support\Facades\Route::has($link['route']))->take(4);

    // Next event with a countdown: the first upcoming one that isn't cancelled.
    $nextEvent = $events->first(fn ($event) => ! $event->is_cancelled);
    $otherEvents = $nextEvent ? $events->reject(fn ($event) => $event->is($nextEvent)) : $events;
    $secondsLeft = $nextEvent ? (int) max(0, now()->diffInSeconds($nextEvent->starts_at, false)) : 0;

    // Ticker speed: roughly constant reading speed whatever the number and length of titles.
    $tickerSeconds = (int) round($notices->sum(fn ($n) => mb_strlen($n->title)) * 0.22 + $notices->count() * 2.5);
@endphp

@section('content')
    {{-- ───────────── Hero ───────────── --}}
    <section class="on-dark relative isolate overflow-hidden bg-brand-deep text-white"
             @if ($multiSlide)
                 x-data="heroSlider({{ $slides->count() }}, 7000)" style="--hero-interval: 7000ms"
                 @mouseenter="hovering = true" @mouseleave="hovering = false" @focusin="focused = true" @focusout="focusOut($event)"
                 :class="{ 'is-paused': paused }" aria-roledescription="carousel" aria-label="{{ __('Highlights') }}"
             @endif>
        {{-- Without photos this is the whole picture: brand light drifting over Himalayan ridges. --}}
        <x-site.brand-backdrop ridges />

        @foreach ($slides as $index => $slide)
            @if ($slide->imageUrl())
                <div @class(['hero-slide', 'is-active' => $index === 0]) style="--kb-origin: {{ $zoomOrigins[$index % count($zoomOrigins)] }}" aria-hidden="true"
                     @if ($multiSlide) :class="{ 'is-active': index === {{ $index }} }" @endif>
                    <img src="{{ $slide->imageUrl() }}" alt="" class="size-full object-cover" decoding="async" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                    <div class="hero-shade"></div>
                </div>
            @endif
        @endforeach

        {{-- The hero's lower edge: foothills in the page colour. --}}
        <svg class="absolute inset-x-0 -bottom-px h-10 w-full sm:h-14 lg:h-20" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path class="ridge-edge" d="M0 100V62c90-8 150-24 230-18 70 5 110 24 190 20 100-5 140-38 240-32 80 5 120 28 200 26 100-3 150-22 240-18 90 4 130 26 220 22 60-3 90-12 120-14v52z"/>
        </svg>

        <div @class([
            'container-site relative flex min-h-[34rem] flex-col justify-center pt-16 sm:min-h-[38rem] lg:min-h-[42rem] lg:pt-20',
            'pb-32 sm:pb-36 lg:pb-44' => $quickLinks->isNotEmpty(),
            'pb-20 sm:pb-24 lg:pb-28' => $quickLinks->isEmpty(),
        ])>
            <div class="grid" @if ($multiSlide) :aria-live="playing ? 'off' : 'polite'" @endif>
                @forelse ($slides as $index => $slide)
                    <div @class(['hero-copy col-start-1 row-start-1 max-w-3xl', 'hero-rise' => $index === 0, 'invisible translate-y-4 opacity-0' => $index > 0])
                         @if ($multiSlide)
                             :class="{ 'invisible translate-y-4 opacity-0': index !== {{ $index }} }"
                             role="group" aria-roledescription="slide" aria-label="{{ __(':current of :total', ['current' => $index + 1, 'total' => $slides->count()]) }}"
                         @endif>
                        @if ($site['tagline'])
                            <p class="text-base font-medium text-gold-bright sm:text-lg">{{ $site['tagline'] }}</p>
                        @endif
                        @if ($index === 0)
                            <h1 class="mt-4 text-[2.5rem] leading-[1.05] font-semibold tracking-[-0.025em] text-balance sm:text-6xl lg:text-7xl">{{ $slide->tr('heading') }}</h1>
                        @else
                            <p class="mt-4 text-[2.5rem] leading-[1.05] font-semibold tracking-[-0.025em] text-balance sm:text-6xl lg:text-7xl">{{ $slide->tr('heading') }}</p>
                        @endif
                        @if ($slide->tr('description'))
                            <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/85">{{ $slide->tr('description') }}</p>
                        @endif
                        <div class="mt-9 flex flex-wrap gap-3">
                            <a href="{{ $slide->primary_url ?: $applyUrl }}" class="btn btn-gold px-6">{{ $slide->tr('primary_label') ?: $applyLabel }}</a>
                            <a href="{{ $slide->secondary_url ?: route('about') }}" class="btn btn-light px-6">{{ $slide->tr('secondary_label') ?: __('Learn more') }}</a>
                        </div>
                    </div>
                @empty
                    <div class="hero-rise max-w-3xl">
                        @if ($site['tagline'])
                            <p class="text-base font-medium text-gold-bright sm:text-lg">{{ $site['tagline'] }}</p>
                        @endif
                        <h1 class="mt-4 text-[2.5rem] leading-[1.05] font-semibold tracking-[-0.025em] text-balance sm:text-6xl lg:text-7xl">{{ $site['school_name'] }}</h1>
                        @if ($site['description'])
                            <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/85">{{ $site['description'] }}</p>
                        @endif
                        <div class="mt-9 flex flex-wrap gap-3">
                            <a href="{{ $applyUrl }}" class="btn btn-gold px-6">{{ $applyLabel }}</a>
                            <a href="{{ route('about') }}" class="btn btn-light px-6">{{ __('Learn more') }}</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if ($multiSlide)
                <div class="mt-10 flex flex-wrap items-center gap-x-4 gap-y-2" x-cloak>
                    <div class="flex items-center">
                        @foreach ($slides as $index => $slide)
                            <button type="button" class="hero-dot grid h-11 w-11 place-items-center" @click="go({{ $index }})"
                                    :class="{ 'is-current': index === {{ $index }}, 'is-static': !playing }" :aria-current="index === {{ $index }}"
                                    aria-label="{{ __('Show slide :number', ['number' => $index + 1]) }}">
                                <span class="relative h-1 w-8 overflow-hidden rounded-full bg-white/30" aria-hidden="true"><span class="hero-progress absolute inset-0 rounded-full bg-gold-bright"></span></span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="prev()" class="grid size-11 place-items-center rounded-full ring-1 ring-white/25 transition-colors ring-inset hover:bg-white/10" aria-label="{{ __('Previous slide') }}">
                            <x-heroicon-m-chevron-left class="size-5" aria-hidden="true" />
                        </button>
                        <button type="button" @click="toggle()" class="grid size-11 place-items-center rounded-full ring-1 ring-white/25 transition-colors ring-inset hover:bg-white/10"
                                :aria-label="playing ? @js(__('Pause slideshow')) : @js(__('Play slideshow'))" aria-label="{{ __('Pause slideshow') }}">
                            <x-heroicon-s-pause class="size-4" x-show="playing" aria-hidden="true" />
                            <x-heroicon-s-play class="size-4" x-show="!playing" x-cloak aria-hidden="true" />
                        </button>
                        <button type="button" @click="next()" class="grid size-11 place-items-center rounded-full ring-1 ring-white/25 transition-colors ring-inset hover:bg-white/10" aria-label="{{ __('Next slide') }}">
                            <x-heroicon-m-chevron-right class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ───────────── Quick links, overlapping the hero's edge ───────────── --}}
    @if ($quickLinks->isNotEmpty())
        <nav aria-label="{{ __('Quick links') }}" class="container-site relative z-10 -mt-20 sm:-mt-24 lg:-mt-28">
            <ul @class(['grid grid-cols-2 gap-3 sm:gap-4', $lgCols[$quickLinks->count()]])>
                @foreach ($quickLinks as $link)
                    <li>
                        <a href="{{ route($link['route']) }}"
                           class="card-lift group flex h-full min-h-20 items-center gap-3 rounded-(--radius-card) border border-line bg-white p-3.5 shadow-(--shadow-card) sm:gap-4 sm:p-5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand transition-colors duration-300 group-hover:bg-brand group-hover:text-white sm:size-12">
                                <x-dynamic-component :component="'heroicon-o-'.$link['icon']" class="size-6" aria-hidden="true" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block leading-snug font-semibold text-ink">{{ $link['label'] }}</span>
                                <span class="mt-0.5 hidden text-sm leading-snug text-muted sm:block">{{ $link['text'] }}</span>
                            </span>
                            <x-heroicon-m-chevron-right class="hidden size-5 shrink-0 text-slate-400 transition duration-300 group-hover:translate-x-0.5 group-hover:text-brand lg:block" aria-hidden="true" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif

    {{-- ───────────── Latest notices ticker ───────────── --}}
    @if ($notices->isNotEmpty())
        <section aria-label="{{ __('Latest notices') }}" @class(['container-site relative z-10', 'mt-6 sm:mt-8' => $quickLinks->isNotEmpty(), '-mt-8' => $quickLinks->isEmpty()])>
            <div class="ticker flex items-stretch overflow-hidden rounded-full border border-line bg-white shadow-(--shadow-card)"
                 @if ($notices->count() > 1) x-data="{ paused: false }" :class="{ 'is-paused': paused }" @endif>
                <a href="{{ route('notices.index') }}" class="flex shrink-0 items-center gap-2.5 bg-brand py-2 pr-4 pl-4 text-sm font-semibold text-white hover:bg-brand-900 sm:pr-5 sm:pl-5">
                    <span class="ticker-live" aria-hidden="true"></span>
                    <span>{{ __('Notices') }}</span>
                </a>
                @if ($notices->count() > 1)
                    <div class="ticker-viewport relative min-w-0 flex-1 overflow-hidden">
                        <div class="ticker-track flex w-max" style="--ticker-duration: {{ $tickerSeconds }}s">
                            @include('site.partials.ticker-items', ['copy' => false, 'looping' => true])
                            @include('site.partials.ticker-items', ['copy' => true, 'looping' => true])
                        </div>
                    </div>
                    <button type="button" x-cloak @click="paused = !paused" class="grid w-12 shrink-0 place-items-center border-l border-line text-brand hover:bg-brand-50 motion-reduce:hidden"
                            :aria-label="paused ? @js(__('Play notices')) : @js(__('Pause notices'))" aria-label="{{ __('Pause notices') }}">
                        <x-heroicon-s-pause class="size-4" x-show="!paused" aria-hidden="true" />
                        <x-heroicon-s-play class="size-4" x-show="paused" x-cloak aria-hidden="true" />
                    </button>
                @else
                    <div class="flex min-w-0 flex-1 items-center">
                        @include('site.partials.ticker-items', ['copy' => false, 'looping' => false])
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ───────────── Welcome + principal ───────────── --}}
    @if ($on('welcome'))
        <section class="py-20 sm:py-24">
            <div class="container-site grid items-center gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
                @php $hasPortrait = (bool) $principal?->imageUrl(); @endphp
                @if ($hasPortrait)
                    <figure class="mx-auto w-full max-w-md lg:max-w-none" data-reveal>
                        <div class="relative">
                            <div class="absolute -right-3 -bottom-3 hidden h-full w-full rounded-(--radius-card) border-2 border-gold sm:block" aria-hidden="true"></div>
                            <x-site.image :src="$principal->imageUrl()" :alt="$principal->datum('name', __('Principal'))" icon="user"
                                          class="relative aspect-[4/5] w-full rounded-(--radius-card)" />
                        </div>
                        @if ($principal->datum('name'))
                            <figcaption class="mt-6">
                                <span class="block font-semibold text-ink">{{ $principal->datum('name') }}</span>
                                <span class="block text-sm text-muted">{{ $principal->datum('designation', __('Principal')) }}</span>
                            </figcaption>
                        @endif
                    </figure>
                @endif
                <div @class(['lg:col-span-2 max-w-3xl' => ! $hasPortrait]) data-reveal>
                    <h2 class="text-3xl font-semibold tracking-tight text-balance text-brand sm:text-4xl">{{ $sec('welcome', 'title', __('Welcome to :school', ['school' => $site['school_name']])) }}</h2>
                    @if ($text = $sec('welcome', 'content'))
                        <x-site.rich-text :html="$text" class="mt-6 text-muted" />
                    @elseif ($site['description'])
                        <p class="mt-6 text-lg leading-relaxed text-muted">{{ $site['description'] }}</p>
                    @endif
                    @if ($principal?->excerpt)
                        <blockquote class="relative mt-8 rounded-(--radius-card) bg-brand-50 py-6 pr-6 pl-14 text-lg leading-relaxed text-ink">
                            <svg class="absolute top-5 left-5 size-6 text-gold-ink" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 5C6 6.6 4 9.5 4 13.4V19h6v-6H7.1c.1-2.5 1.3-4.2 3.6-5.3L9.6 5Zm10 0C16 6.6 14 9.5 14 13.4V19h6v-6h-2.9c.1-2.5 1.3-4.2 3.6-5.3L19.6 5Z"/></svg>
                            {{ $principal->excerpt }}
                            @if (! $hasPortrait && $principal->datum('name'))
                                <footer class="mt-3 text-base text-muted">{{ $principal->datum('name') }}, {{ $principal->datum('designation', __('Principal')) }}</footer>
                            @endif
                        </blockquote>
                    @endif
                    <div class="mt-8 flex flex-wrap gap-3">
                        @if ($principal)
                            <a href="{{ route('about.show', $principal) }}" class="btn btn-primary">{{ __("Read the principal's message") }}</a>
                        @endif
                        <a href="{{ route('about') }}" class="btn btn-outline">{{ __('About the school') }}</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Statistics: brand band, numbers count up when scrolled into view ───────────── --}}
    @if ($statistics->isNotEmpty())
        <section class="relative isolate overflow-hidden bg-brand-deep text-white" aria-label="{{ __('School at a glance') }}">
            <x-site.brand-backdrop :animated="false" />
            <dl class="container-site grid grid-cols-2 gap-x-6 gap-y-10 py-14 sm:py-16 {{ $mdCols[min($statistics->count(), 4)] }} lg:py-20">
                @foreach ($statistics as $stat)
                    @php $countable = preg_match('/^\d{1,3}(,\d{2,3})*(\.\d+)?$|^\d+(\.\d+)?$/', (string) $stat->value) === 1; @endphp
                    <div class="flex flex-col border-l-2 border-gold-bright/70 pl-4 sm:pl-6">
                        <dt class="order-2 mt-2 text-sm leading-snug text-white/80 sm:text-base">{{ $stat->label }}</dt>
                        <dd class="order-1 text-4xl leading-none font-semibold tracking-tight tabular-nums sm:text-5xl lg:text-6xl">
                            <span class="sr-only">{{ $stat->value }}{{ $stat->suffix }}</span>
                            <span aria-hidden="true"><span @if ($countable) data-count-to="{{ str_replace(',', '', $stat->value) }}" @endif>{{ $stat->value }}</span><span class="text-gold-bright">{{ $stat->suffix }}</span></span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- ───────────── Academic programs ───────────── --}}
    @if ($programs->isNotEmpty())
        <section class="py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('programs', 'title', __('Academic programs'))" :subtitle="$sec('programs', 'subtitle')"
                                        :link="route('academics.index')" :link-label="__('View all programs')" data-reveal />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 {{ $lgCols[min($programs->count(), 4)] }}" data-reveal-group>
                    @foreach ($programs as $program)
                        <article class="card-lift group relative flex flex-col overflow-hidden rounded-(--radius-card) border border-line bg-white">
                            <div class="aspect-[16/9] overflow-hidden sm:aspect-[4/3]">
                                <x-site.image :src="$program->imageUrl()" icon="academic-cap" :seed="$program->name" class="size-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                @if ($program->grade_range)
                                    <p class="text-sm font-medium text-gold-ink">{{ $program->grade_range }}</p>
                                @endif
                                <h3 class="mt-1 text-lg font-semibold text-ink">
                                    <a href="{{ route('academics.program', $program) }}" class="after:absolute after:inset-0 group-hover:text-brand">{{ $program->name }}</a>
                                </h3>
                                @if ($program->summary)
                                    <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">{{ $program->summary }}</p>
                                @endif
                                <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-link" aria-hidden="true">
                                    {{ __('Learn more') }}<x-heroicon-m-chevron-right class="size-4 transition-transform duration-300 group-hover:translate-x-0.5" />
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Why choose us ───────────── --}}
    @php $reasons = $sec('why_choose', 'data', [])['items'] ?? []; @endphp
    @if ($on('why_choose') && $reasons)
        <section class="bg-white py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('why_choose', 'title', __('Why families choose us'))" :subtitle="$sec('why_choose', 'subtitle')" data-reveal />
                <ul class="mt-12 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                    @foreach ($reasons as $reason)
                        <li class="group border-t border-line pt-6">
                            <span class="grid size-12 place-items-center rounded-xl bg-brand-50 text-brand transition-colors duration-300 group-hover:bg-brand group-hover:text-white">
                                <x-dynamic-component :component="'heroicon-o-'.($reason['icon'] ?? 'check-badge')" class="size-6" aria-hidden="true" />
                            </span>
                            <h3 class="mt-4 text-lg font-semibold text-ink">{{ $reason['title'] }}</h3>
                            <p class="mt-2 leading-relaxed text-muted">{{ $reason['text'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ───────────── Facilities ───────────── --}}
    @if ($facilities->isNotEmpty())
        <section class="py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('facilities', 'title', __('Our facilities'))" :subtitle="$sec('facilities', 'subtitle')"
                                        :link="route('facilities.index')" :link-label="__('Explore all facilities')" data-reveal />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                    @foreach ($facilities as $facility)
                        <a href="{{ route('facilities.show', $facility) }}" class="card-lift group relative isolate block overflow-hidden rounded-(--radius-card) bg-brand-900">
                            <x-site.image :src="$facility->imageUrl()" icon="building-library" :seed="$facility->title" class="aspect-[4/3] w-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                            <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-brand-900/95 via-brand-900/70 to-transparent p-5 pt-20">
                                <h3 class="flex items-center justify-between gap-3 text-lg font-semibold text-white">
                                    {{ $facility->title }}
                                    <x-heroicon-m-arrow-up-right class="size-5 shrink-0 text-white/70 transition duration-300 group-hover:text-white" aria-hidden="true" />
                                </h3>
                                @if ($facility->summary)
                                    <p class="mt-1 line-clamp-2 text-sm text-white/85">{{ $facility->summary }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Achievements ───────────── --}}
    @if ($achievements->isNotEmpty())
        @php [$lead, $rest] = [$achievements->first(), $achievements->slice(1)]; @endphp
        <section class="bg-white py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('achievements', 'title', __('Achievements'))" :subtitle="$sec('achievements', 'subtitle')"
                                        :link="route('achievements')" :link-label="__('See all achievements')" data-reveal />
                <div class="mt-10 grid gap-8 lg:grid-cols-2">
                    <article class="card-lift group overflow-hidden rounded-(--radius-card) border border-line bg-white" data-reveal>
                        <div class="aspect-[16/9] overflow-hidden">
                            <x-site.image :src="$lead->imageUrl()" icon="trophy" :seed="$lead->title" class="size-full transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                        </div>
                        <div class="p-6">
                            <p class="text-sm font-medium text-gold-ink">{{ __($lead->category->label()) }}@if ($lead->achieved_on), {{ $lead->achieved_on->format('Y') }}@endif</p>
                            <h3 class="mt-1 text-xl font-semibold text-ink">{{ $lead->title }}</h3>
                            @if ($lead->description)<p class="mt-2 leading-relaxed text-muted">{{ $lead->description }}</p>@endif
                        </div>
                    </article>
                    @if ($rest->isNotEmpty())
                        <ul class="divide-y divide-line" data-reveal-group>
                            @foreach ($rest as $item)
                                <li class="flex gap-4 py-5 first:pt-0">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gold-soft text-gold-ink" aria-hidden="true">
                                        <x-heroicon-o-trophy class="size-6" />
                                    </span>
                                    <div>
                                        <p class="text-sm text-muted">{{ __($item->category->label()) }}@if ($item->achieved_on), {{ $item->achieved_on->format('Y') }}@endif</p>
                                        <h3 class="mt-0.5 font-semibold text-ink">{{ $item->title }}</h3>
                                        @if ($item->description)<p class="mt-1 line-clamp-2 text-sm leading-relaxed text-muted">{{ $item->description }}</p>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── News + notices ───────────── --}}
    @if ($news->isNotEmpty() || $notices->isNotEmpty())
        <section class="py-20 sm:py-24">
            <div class="container-site grid gap-12 lg:grid-cols-3">
                @if ($news->isNotEmpty())
                    <div @class(['lg:col-span-2' => $notices->isNotEmpty(), 'lg:col-span-3' => $notices->isEmpty()])>
                        <x-site.section-heading :title="$sec('news_notices', 'title', __('News from school'))" :link="route('news.index')" :link-label="__('All news')" data-reveal />
                        <div @class(['mt-8 grid gap-6 sm:grid-cols-2', 'lg:grid-cols-3' => $notices->isEmpty()]) data-reveal-group>
                            @foreach ($news->take($notices->isNotEmpty() ? 2 : 3) as $article)
                                <x-site.news-card :article="$article" />
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($notices->isNotEmpty())
                    <div @class(['lg:col-span-3' => $news->isEmpty()]) data-reveal>
                        <x-site.section-heading :title="__('Notices')" :link="route('notices.index')" :link-label="__('All notices')" />
                        <ul class="mt-8 divide-y divide-line rounded-(--radius-card) border border-line bg-white px-5">
                            @foreach ($notices as $notice)
                                <x-site.notice-row :notice="$notice" compact />
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ───────────── Upcoming events, the next one with a live countdown ───────────── --}}
    @if ($events->isNotEmpty())
        <section class="bg-white py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('events', 'title', __('Upcoming events'))" :subtitle="$sec('events', 'subtitle')"
                                        :link="route('events.index')" :link-label="__('All events')" data-reveal />
                <div @class(['mt-10 grid gap-6', 'lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]' => $nextEvent && $otherEvents->isNotEmpty(), 'lg:grid-cols-3' => ! $nextEvent])>
                    @if ($nextEvent)
                        @php
                            $countdownParts = [
                                'days' => [intdiv($secondsLeft, 86400), __('Days')],
                                'hours' => [intdiv($secondsLeft % 86400, 3600), __('Hours')],
                                'minutes' => [intdiv($secondsLeft % 3600, 60), __('Minutes')],
                                'seconds' => [$secondsLeft % 60, __('Seconds')],
                            ];
                        @endphp
                        <article class="on-dark card-lift relative isolate flex flex-col justify-between gap-8 overflow-hidden rounded-(--radius-card) p-6 text-white sm:p-8 lg:p-10"
                                 x-data="countdown(@js($nextEvent->starts_at->toIso8601String()))" data-reveal>
                            <x-site.brand-backdrop />
                            <div>
                                <p class="flex items-center gap-2.5 text-sm font-medium text-gold-bright"><span class="ticker-live" aria-hidden="true"></span>{{ __('Next event') }}</p>
                                <h3 class="mt-3 max-w-xl text-2xl leading-tight font-semibold text-balance sm:text-3xl">
                                    <a href="{{ route('events.show', $nextEvent) }}" class="after:absolute after:inset-0 hover:underline hover:underline-offset-4">{{ $nextEvent->title }}</a>
                                </h3>
                                <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/85">
                                    <li class="flex items-center gap-2"><x-heroicon-o-calendar-days class="size-5 shrink-0 text-gold-bright" aria-hidden="true" /><x-site.date :date="$nextEvent->starts_at" time /></li>
                                    @if ($nextEvent->location)
                                        <li class="flex items-center gap-2"><x-heroicon-o-map-pin class="size-5 shrink-0 text-gold-bright" aria-hidden="true" />{{ $nextEvent->location }}</li>
                                    @endif
                                </ul>
                            </div>
                            <div>
                                <dl class="grid max-w-lg grid-cols-4 gap-2 sm:gap-3" aria-hidden="true" x-show="!started" @if ($secondsLeft === 0) style="display: none" @endif>
                                    @foreach ($countdownParts as $unit => [$value, $label])
                                        <div class="flex flex-col-reverse rounded-(--radius-control) bg-white/10 px-1 py-3 text-center ring-1 ring-white/15 ring-inset sm:py-4">
                                            <dt class="mt-1 text-[0.6875rem] text-white/75 sm:text-xs">{{ $label }}</dt>
                                            <dd class="text-2xl leading-none font-semibold tabular-nums sm:text-4xl" x-text="pad({{ $unit }})">{{ str_pad((string) $value, 2, '0', STR_PAD_LEFT) }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                                <p class="inline-flex items-center gap-2 rounded-full bg-gold px-4 py-2 text-sm font-semibold text-on-gold" x-show="started" @if ($secondsLeft > 0) style="display: none" @endif>
                                    {{ __('Happening now') }}
                                </p>
                            </div>
                        </article>
                    @endif
                    @if ($otherEvents->isNotEmpty())
                        <div @class(['grid content-start gap-5', 'lg:col-span-3 lg:grid-cols-3' => ! $nextEvent]) data-reveal-group>
                            @foreach ($otherEvents as $event)
                                <x-site.event-row :event="$event" />
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Gallery ───────────── --}}
    @if ($galleryImages->isNotEmpty())
        <section class="py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('gallery', 'title', __('Life at school'))" :subtitle="$sec('gallery', 'subtitle')"
                                        :link="route('gallery.index')" :link-label="__('View the gallery')" data-reveal />
                <div class="mt-10 grid auto-rows-[10rem] grid-cols-2 gap-3 sm:auto-rows-[13rem] md:grid-cols-3" data-reveal-group>
                    @foreach ($galleryImages as $i => $image)
                        <a href="{{ route('gallery.show', $image->album) }}" @class(['group relative overflow-hidden rounded-(--radius-control) bg-brand-50', 'row-span-2' => $i === 0])>
                            <img src="{{ $image->thumbUrl() }}" alt="{{ $image->caption ?: $image->album->title }}" loading="lazy"
                                 class="size-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.06]">
                            <span class="absolute inset-x-0 bottom-0 translate-y-2 bg-linear-to-t from-brand-900/85 to-transparent p-3 pt-10 text-sm font-medium text-white opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100" aria-hidden="true">{{ $image->album->title }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Testimonials: swipeable carousel ───────────── --}}
    @if ($testimonials->isNotEmpty())
        @php $testimonialTitle = $sec('testimonials', 'title', __('What our community says')); @endphp
        <section class="bg-white py-20 sm:py-24" x-data="carousel" aria-roledescription="carousel" aria-label="{{ $testimonialTitle }}">
            <div class="container-site">
                <div class="flex items-end justify-between gap-6" data-reveal>
                    <x-site.section-heading :title="$testimonialTitle" :subtitle="$sec('testimonials', 'subtitle')" />
                    <div class="flex shrink-0 gap-2" x-show="scrollable" x-cloak>
                        <button type="button" @click="step(-1)" :disabled="atStart" class="grid size-11 place-items-center rounded-full border border-line text-brand transition-colors hover:bg-brand-50 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-transparent" aria-label="{{ __('Previous testimonial') }}">
                            <x-heroicon-m-chevron-left class="size-5" aria-hidden="true" />
                        </button>
                        <button type="button" @click="step(1)" :disabled="atEnd" class="grid size-11 place-items-center rounded-full border border-line text-brand transition-colors hover:bg-brand-50 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-transparent" aria-label="{{ __('Next testimonial') }}">
                            <x-heroicon-m-chevron-right class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                </div>
                <div x-ref="track" tabindex="0" role="group" aria-label="{{ $testimonialTitle }}"
                     class="carousel-track -mx-4 mt-10 flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pt-1 pb-4 sm:mx-0 sm:scroll-px-0 sm:px-0" data-reveal>
                    @foreach ($testimonials as $t)
                        <figure class="relative flex w-[85%] shrink-0 snap-start flex-col rounded-(--radius-card) border border-line bg-surface p-6 sm:w-[calc(50%-0.625rem)] sm:p-7 lg:w-[calc((100%-2.5rem)/3)]"
                                role="group" aria-roledescription="slide" aria-label="{{ __(':current of :total', ['current' => $loop->iteration, 'total' => $loop->count]) }}">
                            <svg class="size-9 text-gold-ink/80" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9.6 5C6 6.6 4 9.5 4 13.4V19h6v-6H7.1c.1-2.5 1.3-4.2 3.6-5.3L9.6 5Zm10 0C16 6.6 14 9.5 14 13.4V19h6v-6h-2.9c.1-2.5 1.3-4.2 3.6-5.3L19.6 5Z"/></svg>
                            <blockquote class="mt-4 flex-1 text-[1.0625rem] leading-relaxed text-ink">{{ $t->body }}</blockquote>
                            <figcaption class="mt-6 flex items-center gap-3 border-t border-line pt-5">
                                @if ($t->photoUrl())
                                    <img src="{{ $t->photoUrl() }}" alt="" class="size-12 rounded-full object-cover" loading="lazy">
                                @else
                                    <span class="grid size-12 place-items-center rounded-full bg-linear-to-br from-brand to-brand-deep font-semibold text-white" aria-hidden="true">{{ mb_substr($t->name, 0, 1) }}</span>
                                @endif
                                <span>
                                    <span class="block font-semibold text-ink">{{ $t->name }}</span>
                                    @if ($t->relationship)<span class="block text-sm text-muted">{{ $t->relationship }}</span>@endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Admission call to action ───────────── --}}
    @if ($on('admission_cta'))
        @php
            $admPhone = $site['admission_phone'] ?: $site['phone'];
            $admEmail = $site['admission_email'] ?: $site['email'];
        @endphp
        <section class="py-20 sm:py-24">
            <div class="container-site" data-reveal>
                <div class="on-dark relative isolate overflow-hidden rounded-(--radius-card) bg-brand-deep px-6 py-12 text-white sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-12 lg:py-16">
                    <x-site.brand-backdrop ridges />
                    <div class="absolute inset-y-0 left-0 w-1.5 bg-gold" aria-hidden="true"></div>
                    <div class="max-w-2xl">
                        <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $sec('admission_cta', 'title', __('Admissions are open')) }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-white/85">{{ $sec('admission_cta', 'subtitle', __('Send us an inquiry and our admissions office will get back to you.')) }}</p>
                        @if ($admPhone || $admEmail)
                            <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/90">
                                @if ($admPhone)<li class="flex items-center gap-2"><x-heroicon-o-phone class="size-4 text-gold-bright" aria-hidden="true" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $admPhone) }}" class="hover:text-white hover:underline">{{ $admPhone }}</a></li>@endif
                                @if ($admEmail)<li class="flex items-center gap-2"><x-heroicon-o-envelope class="size-4 text-gold-bright" aria-hidden="true" /><a href="mailto:{{ $admEmail }}" class="hover:text-white hover:underline">{{ $admEmail }}</a></li>@endif
                            </ul>
                        @endif
                    </div>
                    <div class="mt-8 flex shrink-0 flex-wrap gap-3 lg:mt-0">
                        <a href="{{ route('admissions') }}#inquiry" class="btn btn-gold">{{ __('Send an admission inquiry') }}</a>
                        <a href="{{ route('admissions') }}" class="btn btn-light">{{ __('Admission details') }}</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Contact preview ───────────── --}}
    @if ($on('contact'))
        <section class="border-t border-line bg-white">
            <div class="container-site grid gap-10 py-20 sm:py-24 lg:grid-cols-2 lg:items-center">
                <div data-reveal>
                    <x-site.section-heading :title="$sec('contact', 'title', __('Visit us'))" :subtitle="$sec('contact', 'subtitle', __('Our office is happy to answer your questions or arrange a school visit.'))" />
                    @include('site.partials.contact-details')
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('contact') }}" class="btn btn-primary">{{ __('Contact the school') }}</a>
                        @if (module_enabled('fees'))
                            <a href="{{ route('fees.pay.show') }}" class="btn btn-outline">{{ __('Pay fees online') }}</a>
                        @endif
                    </div>
                </div>
                @if ($site['map_embed_url'])
                    <iframe src="{{ $site['map_embed_url'] }}" title="{{ __('Map showing the location of :school', ['school' => $site['school_name']]) }}" loading="lazy" data-reveal
                            referrerpolicy="no-referrer-when-downgrade" class="aspect-[4/3] w-full rounded-(--radius-card) border border-line"></iframe>
                @endif
            </div>
        </section>
    @endif
@endsection
