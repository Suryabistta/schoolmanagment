{{--
    The signed-in page frame shared by the school admin panel (layouts/admin) and the platform console
    (layouts/console), so the two cannot drift apart: a fixed sidebar on desktop, an off-canvas drawer on
    phones and tablets (Esc, the backdrop and the close button shut it; focus moves into it and back to the
    menu button; the page behind is inert while it is open), a skip link, breadcrumbs, the language switch
    and the account menu.

    Slots: nav (sidebar items: x-admin.nav-group / x-admin.nav-link), sidebarFooter, breadcrumbs (after the
    home crumb), toolbar (top bar, before the language switch), account (account menu items above "Sign out")
    and the default slot (the page). Leave localeUrl null to hide the language switch.
--}}
@props([
    'site',
    'pageTitle',
    'titleSuffix',
    'brand',
    'brandUrl',
    'brandNote' => null,
    'navLabel',
    'homeCrumb',
    'logoutUrl',
    'localeUrl' => null,
])
@php
    $user = auth()->user();
    $locale = app()->getLocale();
    $languages = ['en' => 'English', 'ne' => 'नेपाली'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- pageTitle comes from @yield('title'): Blade has already escaped it. --}}
    <title>{!! $pageTitle !!} | {{ $titleSuffix }}</title>
    <x-brand-style :site="$site" />
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body x-data="adminShell" @keydown.escape.window="closeSidebar()" :class="sidebar && 'max-lg:overflow-hidden'" class="min-h-screen">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-(--radius-control) focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-ink focus:shadow-(--shadow-card)">{{ __('Skip to content') }}</a>

    {{-- Sidebar: always shown from 1024 px; a drawer below that. --}}
    <div x-show="sidebar" x-cloak x-transition.opacity.duration.200ms class="fixed inset-0 z-40 bg-brand-900/40 lg:hidden" @click="closeSidebar()" aria-hidden="true"></div>
    <aside id="app-sidebar" :data-open="sidebar"
           class="admin-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-brand-900 text-white/75 transition-[translate,visibility] duration-200 ease-out
                  max-lg:invisible max-lg:-translate-x-full max-lg:data-open:visible max-lg:data-open:translate-x-0 max-lg:data-open:shadow-xl lg:w-64">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 pr-2 pl-5">
            <a href="{{ $brandUrl }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-(--radius-control)">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-gold text-sm font-bold text-brand-900" aria-hidden="true">{{ mb_substr($brand, 0, 1) }}</span>
                <span class="min-w-0 truncate text-sm font-semibold text-white">{{ $brand }}@if ($brandNote) <span class="font-normal text-white/60">{{ $brandNote }}</span>@endif</span>
            </a>
            <button type="button" x-ref="sidebarClose" @click="closeSidebar()" class="grid size-10 shrink-0 place-items-center rounded-(--radius-control) text-white/75 transition-[background-color,transform] duration-150 hover:bg-white/10 hover:text-white active:scale-95 lg:hidden" aria-label="{{ __('Close menu') }}">
                <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
            </button>
        </div>
        <nav aria-label="{{ $navLabel }}" class="flex-1 overflow-y-auto overscroll-contain px-3 py-4">
            {{ $nav }}
        </nav>
        @isset($sidebarFooter)
            <div class="border-t border-white/10 p-3">{{ $sidebarFooter }}</div>
        @endisset
    </aside>

    <div class="lg:pl-64" :inert="sidebar">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-line bg-white px-3 sm:gap-3 sm:px-6">
            <button type="button" x-ref="menuButton" class="grid size-10 shrink-0 place-items-center rounded-(--radius-control) transition-[background-color,transform] duration-150 hover:bg-surface active:scale-95 lg:hidden"
                    @click="openSidebar()" aria-label="{{ __('Open menu') }}" aria-controls="app-sidebar" :aria-expanded="sidebar.toString()">
                <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
            </button>
            <nav aria-label="{{ __('Breadcrumb') }}" class="min-w-0 flex-1">
                {{-- Phones show the last two steps (parent and current page); every step truncates instead of widening the bar. --}}
                <ol class="flex min-w-0 items-center gap-1.5 overflow-hidden text-sm text-muted [&>li]:min-w-0 [&>li]:truncate [&>li[aria-hidden]]:shrink-0 max-sm:[&>li:not(:nth-last-child(-n+3))]:hidden">
                    <li><a href="{{ $homeCrumb['url'] }}" class="hover:text-ink">{{ $homeCrumb['label'] }}</a></li>
                    {{ $breadcrumbs ?? '' }}
                </ol>
            </nav>
            {{ $toolbar ?? '' }}

            @if ($localeUrl)
                <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.button.focus()">
                    <button type="button" x-ref="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="language-menu"
                            class="flex h-10 items-center gap-1.5 rounded-(--radius-control) px-2 text-sm text-muted transition-[background-color,color,transform] duration-150 hover:bg-surface hover:text-ink active:scale-95"
                            aria-label="{{ __('Language') }}: {{ $languages[$locale] ?? $locale }}">
                        <x-heroicon-o-language class="size-5" aria-hidden="true" />
                        <span class="hidden font-medium sm:inline" lang="{{ $locale }}">{{ $languages[$locale] ?? $locale }}</span>
                    </button>
                    <form id="language-menu" method="POST" action="{{ $localeUrl }}" x-show="open" x-cloak
                          x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                          class="menu-panel absolute right-0 mt-2 w-40 origin-top-right py-1">
                        @csrf
                        @method('PUT')
                        @foreach ($languages as $code => $name)
                            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" aria-pressed="{{ $locale === $code ? 'true' : 'false' }}"
                                    @class(['menu-item justify-between', 'font-semibold text-brand' => $locale === $code])>
                                {{ $name }}
                                @if ($locale === $code)<x-heroicon-o-check class="size-4" aria-hidden="true" />@endif
                            </button>
                        @endforeach
                    </form>
                </div>
            @endif

            <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.button.focus()">
                <button type="button" x-ref="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true" aria-controls="account-menu"
                        class="flex items-center gap-2 rounded-(--radius-control) px-1.5 py-1.5 text-sm transition-[background-color,transform] duration-150 hover:bg-surface active:scale-[0.98] sm:px-2">
                    <span class="grid size-8 place-items-center rounded-full bg-brand-50 font-semibold text-brand" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    <span class="hidden max-w-40 text-left md:block">
                        <span class="block truncate font-medium leading-tight text-ink">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-muted">{{ $user->role->label() }}</span>
                    </span>
                    <span class="sr-only md:hidden">{{ __('Account') }}: {{ $user->name }}</span>
                    <x-heroicon-o-chevron-down class="size-4 text-muted transition-transform duration-200" ::class="open ? 'rotate-180' : ''" aria-hidden="true" />
                </button>
                <div id="account-menu" x-show="open" x-cloak
                     x-transition:enter="motion-pop-enter" x-transition:enter-start="motion-pop-from" x-transition:leave="motion-pop-leave" x-transition:leave-end="motion-pop-from"
                     class="menu-panel absolute right-0 mt-2 w-56 origin-top-right py-1">
                    <div class="border-b border-line px-4 py-2 md:hidden">
                        <p class="truncate text-sm font-medium text-ink">{{ $user->name }}</p>
                        <p class="truncate text-xs text-muted">{{ $user->role->label() }}</p>
                    </div>
                    {{ $account ?? '' }}
                    <form method="POST" action="{{ $logoutUrl }}">
                        @csrf
                        <button type="submit" class="menu-item">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" aria-hidden="true" /> {{ __('Sign out') }}
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1" class="mx-auto max-w-6xl px-4 py-6 focus:outline-none sm:px-6 sm:py-8">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
