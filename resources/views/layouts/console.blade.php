<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | {{ __(':app console', ['app' => config('app.name')]) }}</title>
    <x-brand-style :site="$site" />
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen">
    <header class="console-header bg-brand-900 text-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('console.dashboard') }}" class="flex items-center gap-3">
                <span class="grid size-8 place-items-center rounded-full bg-gold text-sm font-bold text-brand-900" aria-hidden="true">{{ mb_substr(config('app.name'), 0, 1) }}</span>
                <span class="text-sm font-semibold">{{ config('app.name') }} <span class="font-normal text-white/60">{{ __('console') }}</span></span>
            </a>
            <nav aria-label="{{ __('Console') }}" class="flex flex-wrap items-center justify-end gap-1 text-sm">
                <a href="{{ route('console.dashboard') }}" @class(['rounded px-3 py-2 transition-colors duration-150', 'bg-white/10' => request()->routeIs('console.dashboard'), 'text-white/75 hover:text-white' => ! request()->routeIs('console.dashboard')])>{{ __('Overview') }}</a>
                <a href="{{ route('console.schools.index') }}" @class(['rounded px-3 py-2 transition-colors duration-150', 'bg-white/10' => request()->routeIs('console.schools.*'), 'text-white/75 hover:text-white' => ! request()->routeIs('console.schools.*')])>{{ __('Schools') }}</a>
                <a href="{{ route('console.announcements.index') }}" @class(['rounded px-3 py-2 transition-colors duration-150', 'bg-white/10' => request()->routeIs('console.announcements.*'), 'text-white/75 hover:text-white' => ! request()->routeIs('console.announcements.*')])>{{ __('Announcements') }}</a>
                <form method="POST" action="{{ route('console.logout') }}" class="ml-2">
                    @csrf
                    <button type="submit" class="rounded px-3 py-2 text-white/75 transition-colors duration-150 hover:text-white active:text-white">{{ __('Sign out') }}</button>
                </form>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <x-admin.flash />
        @yield('content')
    </main>
</body>
</html>
