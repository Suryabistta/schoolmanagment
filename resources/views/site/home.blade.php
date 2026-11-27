@extends('layouts.site')

@php
    $sec = fn (string $key, string $field, $default = null) => $sections->get($key)?->tr($field) ?: $default;
    $hero = $slides->first();
    $latestNotice = $notices->first();
    $applyUrl = module_enabled('admissions') ? route('admissions') : route('contact');
    $applyLabel = module_enabled('admissions') ? __('Apply now') : __('Contact us');
    // Full class names so Tailwind can detect them.
    $mdCols = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4'];
    $lgCols = [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4'];
@endphp

@section('content')
    {{-- ───────────── Hero ───────────── --}}
    <section class="relative isolate overflow-hidden bg-brand-900 text-white"
             @if ($slides->count() > 1) x-data="{ i: 0, n: {{ $slides->count() }} }" x-init="setInterval(() => { if (!document.hidden) i = (i + 1) % n }, 7000)" @endif>
        @forelse ($slides as $index => $slide)
            <div @if ($slides->count() > 1) x-show="i === {{ $index }}" x-transition.opacity.duration.700ms @if ($index) x-cloak @endif @endif class="absolute inset-0 -z-10">
                @if ($slide->imageUrl())
                    <img src="{{ $slide->imageUrl() }}" alt="" class="size-full object-cover" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif>
                    <div class="absolute inset-0 bg-linear-to-r from-brand-900/95 via-brand-900/75 to-brand-900/25"></div>
                @endif
            </div>
        @empty
        @endforelse

        @if (! $hero?->imageUrl())
            {{-- No photo yet: a quiet Himalayan ridgeline instead of an empty block. --}}
            <svg class="absolute inset-x-0 bottom-0 -z-10 h-1/2 w-full text-brand" viewBox="0 0 1440 400" preserveAspectRatio="none" aria-hidden="true">
                <path fill="currentColor" d="M0 400V250l120-60 90 40 150-130 110 90 70-40 160-120 120 110 90-50 140 120 80-40 130 90 100-60 80 30v270z"/>
                <path fill="currentColor" opacity=".5" d="M0 400V300l160-50 140 60 200-110 160 100 180-70 160 80 190-90 250 120v60z"/>
            </svg>
        @endif

        <div class="container-site flex min-h-[32rem] items-center py-20 sm:min-h-[36rem] lg:min-h-[40rem] lg:py-28">
            @forelse ($slides as $index => $slide)
                <div @if ($slides->count() > 1) x-show="i === {{ $index }}" @if ($index) x-cloak @endif @endif class="max-w-2xl">
                    @if ($site['tagline'])
                        <p class="text-base font-medium text-gold">{{ $site['tagline'] }}</p>
                    @endif
                    @if ($index === 0)
                        <h1 class="mt-4 text-4xl leading-[1.08] font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $slide->tr('heading') }}</h1>
                    @else
                        <p class="mt-4 text-4xl leading-[1.08] font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $slide->tr('heading') }}</p>
                    @endif
                    @if ($slide->tr('description'))
                        <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/80">{{ $slide->tr('description') }}</p>
                    @endif
                    <div class="mt-10 flex flex-wrap gap-3">
                        <a href="{{ $slide->primary_url ?: $applyUrl }}" class="btn btn-gold">{{ $slide->tr('primary_label') ?: $applyLabel }}</a>
                        <a href="{{ $slide->secondary_url ?: route('about') }}" class="btn btn-light">{{ $slide->tr('secondary_label') ?: __('Learn more') }}</a>
                    </div>
                </div>
            @empty
                <div class="max-w-2xl">
                    @if ($site['tagline'])
                        <p class="text-base font-medium text-gold">{{ $site['tagline'] }}</p>
                    @endif
                    <h1 class="mt-4 text-4xl leading-[1.08] font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $site['school_name'] }}</h1>
                    @if ($site['description'])
                        <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/80">{{ $site['description'] }}</p>
                    @endif
                    <div class="mt-10 flex flex-wrap gap-3">
                        <a href="{{ $applyUrl }}" class="btn btn-gold">{{ $applyLabel }}</a>
                        <a href="{{ route('about') }}" class="btn btn-light">{{ __('Learn more') }}</a>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($slides->count() > 1)
            <div class="absolute inset-x-0 bottom-24 sm:bottom-28">
                <div class="container-site flex gap-2">
                    @foreach ($slides as $index => $slide)
                        <button type="button" @click="i = {{ $index }}" :aria-current="i === {{ $index }}"
                                :class="i === {{ $index }} ? 'w-8 bg-gold' : 'w-4 bg-white/40 hover:bg-white/70'"
                                class="h-1.5 rounded-full transition-all" aria-label="{{ __('Show slide :number', ['number' => $index + 1]) }}"></button>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- Latest notice strip, overlapping the hero --}}
    @if ($latestNotice)
        <div class="container-site relative z-10 -mt-12">
            <div class="flex flex-col gap-3 rounded-(--radius-card) border border-line bg-white p-5 shadow-(--shadow-card) sm:flex-row sm:items-center sm:gap-6 sm:px-6">
                <span class="flex shrink-0 items-center gap-2 text-sm font-semibold text-brand">
                    <x-heroicon-o-megaphone class="size-5 text-gold" aria-hidden="true" /> {{ __('Latest notice') }}
                </span>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('notices.show', $latestNotice) }}" class="line-clamp-2 font-medium text-ink hover:text-brand sm:line-clamp-1">{{ $latestNotice->title }}</a>
                    <x-site.date :date="$latestNotice->published_at" class="text-sm text-muted" />
                </div>
                <a href="{{ route('notices.index') }}" class="shrink-0 text-sm font-semibold text-link hover:underline">{{ __('All notices') }}</a>
            </div>
        </div>
    @endif

    {{-- ───────────── Welcome + principal ───────────── --}}
    @if ($on('welcome'))
        <section class="py-20 sm:py-24">
            <div class="container-site grid items-center gap-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
                @php $hasPortrait = (bool) $principal?->imageUrl(); @endphp
                @if ($hasPortrait)
                    <figure class="mx-auto w-full max-w-md lg:max-w-none">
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
                <div @class(['lg:col-span-2 max-w-3xl' => ! $hasPortrait])>
                    <h2 class="text-3xl font-semibold tracking-tight text-balance text-brand sm:text-4xl">{{ $sec('welcome', 'title', __('Welcome to :school', ['school' => $site['school_name']])) }}</h2>
                    @if ($text = $sec('welcome', 'content'))
                        <x-site.rich-text :html="$text" class="mt-6 text-muted" />
                    @elseif ($site['description'])
                        <p class="mt-6 text-lg leading-relaxed text-muted">{{ $site['description'] }}</p>
                    @endif
                    @if ($principal?->excerpt)
                        <blockquote class="mt-8 border-l-2 border-gold pl-6 text-lg leading-relaxed text-ink italic">
                            “{{ $principal->excerpt }}”
                            @if (! $hasPortrait && $principal->datum('name'))
                                <footer class="mt-3 text-base not-italic text-muted">{{ $principal->datum('name') }}, {{ $principal->datum('designation', __('Principal')) }}</footer>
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

    {{-- ───────────── Statistics ───────────── --}}
    @if ($statistics->isNotEmpty())
        <section class="border-y border-line bg-white" aria-label="{{ __('School at a glance') }}">
            <dl class="container-site grid grid-cols-2 divide-line {{ $mdCols[min($statistics->count(), 4)] }} md:divide-x">
                @foreach ($statistics as $stat)
                    <div class="flex flex-col px-2 py-8 text-center md:py-10">
                        <dt class="order-2 mt-1 text-sm text-muted">{{ $stat->label }}</dt>
                        <dd class="text-4xl font-semibold tracking-tight text-brand tabular-nums sm:text-5xl">{{ $stat->value }}<span class="text-gold">{{ $stat->suffix }}</span></dd>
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
                                        :link="route('academics.index')" :link-label="__('View all programs')" />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 {{ $lgCols[min($programs->count(), 4)] }}">
                    @foreach ($programs as $program)
                        <article class="group flex flex-col overflow-hidden rounded-(--radius-card) border border-line bg-white">
                            <x-site.image :src="$program->imageUrl()" icon="academic-cap" class="aspect-[4/3] w-full" />
                            <div class="flex flex-1 flex-col p-5">
                                @if ($program->grade_range)
                                    <p class="text-sm font-medium text-gold">{{ $program->grade_range }}</p>
                                @endif
                                <h3 class="mt-1 text-lg font-semibold text-ink">{{ $program->name }}</h3>
                                @if ($program->summary)
                                    <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">{{ $program->summary }}</p>
                                @endif
                                <a href="{{ route('academics.program', $program) }}" class="mt-4 text-sm font-semibold text-link hover:underline">
                                    {{ __('Learn more') }}<span class="sr-only"> {{ __('about :name', ['name' => $program->name]) }}</span>
                                </a>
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
                <x-site.section-heading :title="$sec('why_choose', 'title', __('Why families choose us'))" :subtitle="$sec('why_choose', 'subtitle')" />
                <ul class="mt-12 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($reasons as $reason)
                        <li class="border-t border-line pt-6">
                            <span class="grid size-11 place-items-center rounded-full bg-brand-50 text-brand">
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
                                        :link="route('facilities.index')" :link-label="__('Explore all facilities')" />
                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($facilities as $facility)
                        <a href="{{ route('facilities.show', $facility) }}" class="group relative isolate block overflow-hidden rounded-(--radius-card) bg-brand-900">
                            <x-site.image :src="$facility->imageUrl()" icon="building-library" class="aspect-[4/3] w-full transition-transform duration-500 group-hover:scale-[1.03]" />
                            <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-brand-900/90 to-transparent p-5 pt-16">
                                <h3 class="text-lg font-semibold text-white">{{ $facility->title }}</h3>
                                @if ($facility->summary)
                                    <p class="mt-1 line-clamp-2 text-sm text-white/80">{{ $facility->summary }}</p>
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
                                        :link="route('achievements')" :link-label="__('See all achievements')" />
                <div class="mt-10 grid gap-8 lg:grid-cols-2">
                    <article class="overflow-hidden rounded-(--radius-card) border border-line">
                        <x-site.image :src="$lead->imageUrl()" icon="trophy" class="aspect-[16/9] w-full" />
                        <div class="p-6">
                            <p class="text-sm font-medium text-gold">{{ __($lead->category->label()) }}@if ($lead->achieved_on), {{ $lead->achieved_on->format('Y') }}@endif</p>
                            <h3 class="mt-1 text-xl font-semibold text-ink">{{ $lead->title }}</h3>
                            @if ($lead->description)<p class="mt-2 leading-relaxed text-muted">{{ $lead->description }}</p>@endif
                        </div>
                    </article>
                    @if ($rest->isNotEmpty())
                        <ul class="divide-y divide-line">
                            @foreach ($rest as $item)
                                <li class="flex gap-4 py-5 first:pt-0">
                                    <x-heroicon-o-trophy class="mt-1 size-6 shrink-0 text-gold" aria-hidden="true" />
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
                        <x-site.section-heading :title="$sec('news_notices', 'title', __('News from school'))" :link="route('news.index')" :link-label="__('All news')" />
                        <div class="mt-8 grid gap-6 sm:grid-cols-2">
                            @foreach ($news->take($notices->isNotEmpty() ? 2 : 3) as $article)
                                <x-site.news-card :article="$article" />
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($notices->isNotEmpty())
                    <div @class(['lg:col-span-3' => $news->isEmpty()])>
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

    {{-- ───────────── Upcoming events ───────────── --}}
    @if ($events->isNotEmpty())
        <section class="bg-white py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('events', 'title', __('Upcoming events'))" :subtitle="$sec('events', 'subtitle')"
                                        :link="route('events.index')" :link-label="__('All events')" />
                <div class="mt-10 grid gap-5 lg:grid-cols-3">
                    @foreach ($events as $event)
                        <x-site.event-row :event="$event" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Gallery ───────────── --}}
    @if ($galleryImages->isNotEmpty())
        <section class="py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('gallery', 'title', __('Life at school'))" :subtitle="$sec('gallery', 'subtitle')"
                                        :link="route('gallery.index')" :link-label="__('View the gallery')" />
                <div class="mt-10 grid auto-rows-[10rem] grid-cols-2 gap-3 sm:auto-rows-[13rem] md:grid-cols-3">
                    @foreach ($galleryImages as $i => $image)
                        <a href="{{ route('gallery.show', $image->album) }}" @class(['group overflow-hidden rounded-(--radius-control)', 'row-span-2' => $i === 0])>
                            <img src="{{ $image->thumbUrl() }}" alt="{{ $image->caption ?: $image->album->title }}" loading="lazy"
                                 class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───────────── Testimonials ───────────── --}}
    @if ($testimonials->isNotEmpty())
        <section class="bg-white py-20 sm:py-24">
            <div class="container-site">
                <x-site.section-heading :title="$sec('testimonials', 'title', __('What our community says'))" :subtitle="$sec('testimonials', 'subtitle')" />
                <div class="-mx-4 mt-10 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0 lg:grid lg:grid-cols-3 lg:overflow-visible">
                    @foreach ($testimonials as $t)
                        <figure class="flex w-[85%] shrink-0 snap-start flex-col rounded-(--radius-card) border border-line bg-surface p-6 sm:w-[60%] lg:w-auto">
                            <x-heroicon-s-chat-bubble-bottom-center-text class="size-7 text-gold" aria-hidden="true" />
                            <blockquote class="mt-4 flex-1 leading-relaxed text-ink">“{{ $t->body }}”</blockquote>
                            <figcaption class="mt-6 flex items-center gap-3">
                                @if ($t->photoUrl())
                                    <img src="{{ $t->photoUrl() }}" alt="" class="size-11 rounded-full object-cover" loading="lazy">
                                @else
                                    <span class="grid size-11 place-items-center rounded-full bg-brand text-sm font-semibold text-white" aria-hidden="true">{{ mb_substr($t->name, 0, 1) }}</span>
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
            <div class="container-site">
                <div class="relative overflow-hidden rounded-(--radius-card) bg-brand px-6 py-12 text-white sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-12 lg:py-16">
                    <div class="absolute inset-y-0 left-0 w-1.5 bg-gold" aria-hidden="true"></div>
                    <div class="max-w-2xl">
                        <h2 class="text-3xl font-semibold tracking-tight text-balance">{{ $sec('admission_cta', 'title', __('Admissions are open')) }}</h2>
                        <p class="mt-4 text-lg leading-relaxed text-white/80">{{ $sec('admission_cta', 'subtitle', __('Send us an inquiry and our admissions office will get back to you.')) }}</p>
                        @if ($admPhone || $admEmail)
                            <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/85">
                                @if ($admPhone)<li class="flex items-center gap-2"><x-heroicon-o-phone class="size-4 text-gold" aria-hidden="true" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $admPhone) }}" class="hover:text-white">{{ $admPhone }}</a></li>@endif
                                @if ($admEmail)<li class="flex items-center gap-2"><x-heroicon-o-envelope class="size-4 text-gold" aria-hidden="true" /><a href="mailto:{{ $admEmail }}" class="hover:text-white">{{ $admEmail }}</a></li>@endif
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
                <div>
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
                    <iframe src="{{ $site['map_embed_url'] }}" title="{{ __('Map showing the location of :school', ['school' => $site['school_name']]) }}" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade" class="aspect-[4/3] w-full rounded-(--radius-card) border border-line"></iframe>
                @endif
            </div>
        </section>
    @endif
@endsection
