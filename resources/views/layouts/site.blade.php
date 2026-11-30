@php
    $nav = \App\Support\Navigation::main();
    $isActive = fn (array $item) => request()->routeIs(...(array) $item['match']);
    $pageTitle = trim($__env->yieldContent('title'));
    $locale = app()->getLocale();
    $languages = ['en' => 'English', 'ne' => 'नेपाली'];
    $fullTitle = $pageTitle ? $pageTitle.' | '.$site['school_name'] : $site['school_name'].($site['tagline'] ? ' | '.$site['tagline'] : '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('site.partials.seo', ['fullTitle' => $fullTitle])
    <x-brand-style :site="$site" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2">{{ __('Skip to content') }}</a>

    {{-- Top information bar --}}
    <div class="on-dark hidden bg-brand-900 text-[0.8125rem] text-white/80 md:block">
        <div class="container-site flex h-10 items-center justify-between gap-6">
            <ul class="flex min-w-0 items-center gap-6">
                @if ($site['phone'])
                    <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="flex items-center gap-1.5 hover:text-white"><x-heroicon-o-phone class="size-4" aria-hidden="true" />{{ $site['phone'] }}</a></li>
                @endif
                @if ($site['email'])
                    <li><a href="mailto:{{ $site['email'] }}" class="flex items-center gap-1.5 hover:text-white"><x-heroicon-o-envelope class="size-4" aria-hidden="true" />{{ $site['email'] }}</a></li>
                @endif
                @if ($site['address'])
                    <li class="hidden items-center gap-1.5 truncate lg:flex"><x-heroicon-o-map-pin class="size-4 shrink-0" aria-hidden="true" />{{ $site['address'] }}</li>
                @endif
                @if ($site['office_hours'])
                    <li class="hidden items-center gap-1.5 xl:flex"><x-heroicon-o-clock class="size-4" aria-hidden="true" />{{ $site['office_hours'] }}</li>
                @endif
            </ul>
            @if ($socialLinks->isNotEmpty())
                <ul class="flex items-center gap-1">
                    @foreach ($socialLinks as $link)
                        <li><a href="{{ $link->url }}" target="_blank" rel="noopener" class="grid size-8 place-items-center rounded hover:bg-white/10 hover:text-white" aria-label="{{ ucfirst($link->platform) }}"><x-social-icon :platform="$link->platform" class="size-3.5" /></a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Main header: logo row, then a full-width navigation row on large screens (10 items need the room). --}}
    <header x-data="{ open: false }" @keydown.escape.window="open = false"
            class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/90">
        <div class="container-site flex h-[4.5rem] items-center justify-between gap-4 lg:h-20">
            <x-site.logo :site="$site" />

            <div class="flex items-center gap-2">
                <ul class="hidden items-center gap-1 text-sm lg:flex" aria-label="{{ __('Language') }}">
                    @foreach ($languages as $code => $name)
                        @if (! $loop->first)<li aria-hidden="true" class="text-line">|</li>@endif
                        <li><a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" lang="{{ $code }}" hreflang="{{ $code }}"
                               @if ($locale === $code) aria-current="true" @endif
                               @class(['rounded px-1.5 py-1 font-medium', 'text-brand underline underline-offset-4' => $locale === $code, 'text-muted hover:text-brand' => $locale !== $code])>{{ $name }}</a></li>
                    @endforeach
                </ul>
                @if (module_enabled('admissions'))
                    <a href="{{ route('admissions') }}#inquiry" class="btn btn-gold hidden sm:inline-flex">{{ __('Apply now') }}</a>
                @endif
                <button type="button" class="grid size-11 place-items-center rounded-(--radius-control) text-brand hover:bg-brand-50 lg:hidden"
                        @click="open = !open" :aria-expanded="open" aria-controls="mobile-nav">
                    <span class="sr-only">{{ __('Menu') }}</span>
                    <x-heroicon-o-bars-3 class="size-6" x-show="!open" aria-hidden="true" />
                    <x-heroicon-o-x-mark class="size-6" x-show="open" x-cloak aria-hidden="true" />
                </button>
            </div>
        </div>

        <nav aria-label="{{ __('Main') }}" class="hidden border-t border-line lg:block">
            <ul class="container-site flex items-center justify-between">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" @if ($isActive($item)) aria-current="page" @endif
                           @class([
                               'relative block py-3.5 text-[0.875rem] font-medium whitespace-nowrap transition-colors',
                               'text-brand after:absolute after:inset-x-0 after:-bottom-px after:h-0.5 after:bg-gold' => $isActive($item),
                               'text-ink/75 hover:text-brand' => ! $isActive($item),
                           ])>{{ __($item['label']) }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Mobile navigation --}}
        <nav id="mobile-nav" aria-label="{{ __('Mobile') }}" x-show="open" x-collapse x-cloak class="border-t border-line bg-white lg:hidden">
            <ul class="container-site grid gap-0.5 py-3 sm:grid-cols-2">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" @if ($isActive($item)) aria-current="page" @endif
                           @class([
                               'flex min-h-11 items-center rounded-(--radius-control) px-3 text-[0.9375rem] font-medium',
                               'bg-brand-50 text-brand' => $isActive($item),
                               'text-ink hover:bg-surface' => ! $isActive($item),
                           ])>{{ __($item['label']) }}</a>
                    </li>
                @endforeach
            </ul>
            <ul class="container-site flex items-center gap-2 border-t border-line py-3 text-sm" aria-label="{{ __('Language') }}">
                @foreach ($languages as $code => $name)
                    <li><a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" lang="{{ $code }}" hreflang="{{ $code }}"
                           @if ($locale === $code) aria-current="true" @endif
                           @class(['flex min-h-11 items-center rounded-(--radius-control) px-3 font-medium', 'bg-brand-50 text-brand' => $locale === $code, 'text-ink hover:bg-surface' => $locale !== $code])>{{ $name }}</a></li>
                @endforeach
            </ul>
            <div class="container-site space-y-3 border-t border-line py-4 sm:hidden">
                @if (module_enabled('admissions'))
                    <a href="{{ route('admissions') }}#inquiry" class="btn btn-gold w-full">{{ __('Apply now') }}</a>
                @endif
                @if ($site['phone'])
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="flex items-center gap-2 text-sm text-muted"><x-heroicon-o-phone class="size-4" aria-hidden="true" />{{ $site['phone'] }}</a>
                @endif
            </div>
        </nav>
    </header>

    <main id="main" class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="on-dark bg-brand-900 text-white/75">
        <div class="h-1 bg-gold"></div>
        <div class="container-site grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
            <div>
                <x-site.logo :site="$site" inverse />
                @if ($site['footer_about'] ?: $site['description'])
                    <p class="mt-5 max-w-sm text-sm leading-relaxed">{{ $site['footer_about'] ?: $site['description'] }}</p>
                @endif
                @if ($socialLinks->isNotEmpty())
                    <ul class="mt-6 flex gap-2">
                        @foreach ($socialLinks as $link)
                            <li><a href="{{ $link->url }}" target="_blank" rel="noopener" class="grid size-10 place-items-center rounded-full border border-white/15 hover:border-gold-bright hover:text-gold-bright" aria-label="{{ ucfirst($link->platform) }}"><x-social-icon :platform="$link->platform" /></a></li>
                        @endforeach
                    </ul>
                @endif
                @if (module_enabled('portal') && \App\Support\AppDownload::available())
                    <a href="{{ route('app.download') }}" class="mt-6 inline-flex min-h-11 items-center gap-3 rounded-xl border border-white/15 bg-white/5 px-4 py-2.5 text-sm hover:border-gold-bright hover:text-white" download>
                        <x-heroicon-o-device-phone-mobile class="size-5 shrink-0 text-gold-bright" aria-hidden="true" />
                        <span>
                            <span class="block font-semibold text-white">{{ __('Get the Android app') }}</span>
                            <span class="block text-xs text-white/60">{{ __('For parents, students and staff') }} · {{ \App\Support\AppDownload::sizeLabel() }}</span>
                        </span>
                    </a>
                @endif
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">{{ __('Explore') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach (collect($nav)->reject(fn ($i) => isset($i['any_module']) || in_array($i['route'], ['home', 'contact', 'gallery.index', 'achievements']))->take(5) as $item)
                        <li><a href="{{ route($item['route']) }}" class="hover:text-white">{{ __($item['label']) }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">{{ __('Stay informed') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach (['notices' => ['Notices', 'notices.index'], 'news' => ['News', 'news.index'], 'events' => ['Events', 'events.index'], 'gallery' => ['Gallery', 'gallery.index'], 'achievements' => ['Achievements', 'achievements']] as $module => [$label, $route])
                        @if (module_enabled($module))
                            <li><a href="{{ route($route) }}" class="hover:text-white">{{ __($label) }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-white">{{ __('Visit or call us') }}</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @if ($site['address'])
                        <li class="flex gap-2.5"><x-heroicon-o-map-pin class="mt-0.5 size-4 shrink-0 text-gold-bright" aria-hidden="true" /><span>{{ $site['address'] }}</span></li>
                    @endif
                    @if ($site['phone'])
                        <li class="flex gap-2.5"><x-heroicon-o-phone class="mt-0.5 size-4 shrink-0 text-gold-bright" aria-hidden="true" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['phone']) }}" class="hover:text-white">{{ $site['phone'] }}</a></li>
                    @endif
                    @if ($site['email'])
                        <li class="flex gap-2.5"><x-heroicon-o-envelope class="mt-0.5 size-4 shrink-0 text-gold-bright" aria-hidden="true" /><a href="mailto:{{ $site['email'] }}" class="break-all hover:text-white">{{ $site['email'] }}</a></li>
                    @endif
                    @if ($site['office_hours'])
                        <li class="flex gap-2.5"><x-heroicon-o-clock class="mt-0.5 size-4 shrink-0 text-gold-bright" aria-hidden="true" /><span>{{ $site['office_hours'] }}</span></li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-site flex flex-col gap-2 py-5 text-xs text-white/60 sm:flex-row sm:items-center sm:justify-between">
                <p>{{ $site['copyright_text'] ?: __('© :year :school. All rights reserved.', ['year' => now()->year, 'school' => $site['school_name']]) }}</p>
                @if ($privacyPublished)
                    <a href="{{ route('page.show', \App\Models\Page::PRIVACY_POLICY) }}" class="hover:text-white">{{ __('Privacy policy') }}</a>
                @endif
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
